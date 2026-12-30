# Bundle classes

Every node, media, paragraph and content block bundle on this site loads as its own PHP class, called a bundle class. Custom code reads and writes fields through typed methods on these classes instead of calling `get('field_...')`. Read this page before you add a field, add a bundle or write code that reads a field.

## The 2 entity layers

The bundle classes live in 2 modules. Feature modules depend on them and hold all the behavior.

| Module | Holds | Registers its classes with |
|---|---|---|
| `ct_entity` | Base classes, the field readers, the interfaces and traits for CivicTheme fields that more than 1 bundle shares, and a class for every CivicTheme bundle. It references no site code, so another CivicTheme site can reuse it. | A fill-in `hook_entity_bundle_info_alter()` that assigns a class only to a bundle no other class claims |
| `do_entity` | The site's own bundles (`Blog`, `Project`, `Package`, `Divider`, `ImageList`, `Steps`, `StepsItem`, `FromLibrary`, `Basic`) and overrides of the CivicTheme bundles the site adds fields to (`AutomatedList`, `ManualList`) | The core `#[Bundle]` attribute |

Core applies `#[Bundle]` attributes before alter hooks run, so a `do_entity` override always wins over the `ct_entity` default for the same bundle. Only `do_entity` declares `#[Bundle]` on a CivicTheme bundle. That keeps 1 owner per bundle, because PHP allows a class 1 parent and core allows a bundle 1 class.

How a field is read depends on how many bundles carry it:

- **A field more than 1 bundle carries** belongs to a concept. `<Concept>FieldInterface` declares its getters and setters, and a `<Concept>FieldTrait` per entity type implements them. A concept can group fields that travel together: `BannerFieldInterface` covers the banner type, theme, background, featured image and blend mode.
- **A field only 1 bundle carries** gets a plain getter and setter on that bundle class, with no interface. `Iframe::getHeight()` and `Project::getClient()` are examples.

An interface that more than 1 entity type implements sits in `Drupal\ct_entity\Entity`. `BannerFieldInterface` covers pages and the banner block, and `SummaryFieldInterface` covers nodes and card paragraphs. An interface for 1 entity type sits in that type's namespace, such as `Node\PageLayoutFieldInterface`.

The contributed [Bundle Class Generator](https://www.drupal.org/project/bundle_class_generator) module generates the base classes, interfaces, traits, bundle classes and accessor tests of both layers, as described in [Regenerate the bundle classes](#regenerate-the-bundle-classes). The generated code never references the generator, so `composer.json` lists the module in `require-dev` and the `local` config split enables it in local environments only. Each layer module holds a `bundle_class_generator.manifest.yml` that records its plan and the files the generator wrote. 2 parts are written by hand:

- `ct_entity`: `Paragraph\ImageFieldInterface` and its trait, and the `getSourceFieldName()` and `getSourceFile()` methods of the media base class and interface.
- `do_entity`: `Node\ProjectStatusLabelTrait`, which holds `getProjectStatusLabel()`. A generated class lists it as a hand-written trait.

The following table lists the base classes in `ct_entity`:

| Entity type | Base class | Shared interface |
|---|---|---|
| Node | `AbstractNode`. `Page` and its clones `Blog` and `Project` extend it directly and use the same page traits. | `NodeInterface` |
| Media | `AbstractMedia` | `MediaInterface`, which adds `getSourceFieldName()` and `getSourceFile()` |
| Paragraph | `AbstractParagraph` | `ParagraphInterface` |
| Content block | `AbstractBlockContent` | `BlockContentInterface` |

A base class throws a `LogicException` when a subclass leaves `BUNDLE` unset.

## What belongs in an entity layer

The entity layers translate field storage into typed methods and hold no business logic. Ask 3 questions about a method:

1. Does it read only the entity's own fields, field definitions and references? It belongs in an entity layer.
2. Does it need a service, a query, the current user, the route or config? It belongs in a feature module.
3. Does it change anything as a side effect, such as on save or in a cache? It belongs in a feature module, even when it touches only the entity's own fields.

| Entity layer | Feature module |
|---|---|
| `getFeedSlug()`, `getListTopicIds()` | Joining topic IDs into the `1+2` view argument, building `/feed/{slug}` from config |
| `getProjectStatusLabel()`, which reads its own field's allowed values | Access checks, such as filtering out terms the current user can't view |
| `getTopics()` returning every referenced term | Static loaders such as `loadBySlug()`, which run queries |
| `getSourceFile()`, which follows the media source field | Image style URLs, which need the image style storage |
| Type narrowing, such as `getListItems()` returning only paragraphs | `preSave()` overrides and cache invalidation |

## Read a field

For a shared field, check its interface, then call the getter. The check replaces both the bundle comparison and the `hasField()` guard, and it matches every bundle that carries the field:

```php
if ($node instanceof TopicsFieldInterface) {
  $terms = $node->getTopics();
}
```

For a field only 1 bundle carries, check the bundle class. `do_feed` checks `instanceof AutomatedList` from `do_entity`, because the feed fields sit on the automated list only.

Getters return typed values. An empty field returns `NULL` from a single-value getter, an empty array from a multi-value getter and `FALSE` from a boolean getter. A reference getter returns only entities of its own type and drops a target that no longer exists. A getter for a field missing from the bundle returns the same empty value, so deleting a field from configuration ahead of the code that reads it leaves pages rendering. Setters still throw for a missing field.

A date getter returns a `DrupalDateTime`, and a date range getter returns the `DateRangeItem` that holds both dates.

The following getters are named differently from their fields:

- `SummaryFieldInterface` uses `getSummaryText()` on nodes and paragraphs, because `Paragraph::getSummary()` already exists.
- `ThemeFieldInterface` uses `getComponentTheme()` for `field_c_b_theme` and `field_c_p_theme`, because `BlockContent::getTheme()` already exists. On the banner block, `getBannerTheme()` reads the same field.
- On the banner block, `getBannerBackground()` and `getBannerFeaturedImage()` read `field_c_b_background_image` and `field_c_b_featured_image`, so the block and the page answer the same calls.
- `getBannerComponentsBottom()` reads `field_c_n_banner_components_bott`.
- On `Project`, `getProjectStatus()` reads `field_do_n_status`. `getProjectStatusLabel()` returns the label of the stored key.

## Render referenced entities in the theme

Reference getters skip access checks, so the theme passes their result through `_drevops_viewable_entities()` or `_drevops_viewable_entity()` in `web/themes/custom/drevops/includes/fields.inc`:

```php
$terms = _drevops_viewable_entities($node->getTopics(), $variables);
```

Both helpers drop entities the current user can't view. They add each entity and its access result to the cacheability of `$variables`, so renaming a referenced term invalidates every page that shows it.

## Regenerate the bundle classes

Regenerate both layers after a CivicTheme upgrade and after any change to a bundle or a field. The generator writes code from the plan in each layer's manifest. The plan records how fields group into concepts and what each method is called.

To regenerate both layers:

1. Optional: edit the `plan` section of a manifest when a change needs a decision, such as a new shared field that needs a concept or a method that needs another name. [The manifest](#the-manifest) lists the keys.
2. Check the plans against the fields. Each error names the field, the concept and the fix:

    ```bash
    ahoy drush bcg:validate
    ```

3. Preview the changes. `--modified=fail` stops on generated code someone edited by hand, as [Workflows](#workflows) describes:

    ```bash
    ahoy drush bcg:generate --modified=fail --dry-run --diff
    ```

4. Write the files, then rebuild the caches so core discovers new classes:

    ```bash
    ahoy drush bcg:generate --modified=fail
    ```

    ```bash
    ahoy drush cr
    ```

5. Confirm that the code matches the manifests. The command prints `All ... files are current.`:

    ```bash
    ahoy drush bcg:generate --modified=fail --check
    ```

A run deletes a generated file the plan no longer produces, such as the class of a bundle CivicTheme dropped. It deletes only files the manifest recorded and nobody edited since. Remove the custom code that uses a deleted class or interface before you commit.

The `convert-consumer-drupal-bundle-classes` skill in `web/modules/contrib/bundle_class_generator/skills/` runs these steps with an AI agent. The agent makes the grouping decisions and asks you about the uncertain ones.

### The manifest

Each layer module holds 1 `bundle_class_generator.manifest.yml` in its root directory. `do_entity` depends on `ct_entity`, so the generator reads the `ct_entity` plan first. [The manifest](https://github.com/drevops/bundle_class_generator/blob/1.x/docs/manifest.md) in the module's documentation lists every key, merge state and validation error. The following table lists how the 2 plans differ:

| Setting | `ct_entity` | `do_entity` |
|---|---|---|
| `source` | `dir`: CivicTheme's `config/install` | `site`: the active configuration |
| `registration` | `fill_in`: a generated `EntityBundleInfoAlterHook` | `attribute`: `#[Bundle]` on each class |
| Written by hand | The `Image` concept, listed in `manual` | `ProjectStatusLabelTrait`, listed in `bundles` |
| `exclude` | None | `field_n_metatags`, which only the metatag module reads |

Each field belongs to the lowest layer whose source ships it, so a CivicTheme field on `Blog` is still read through `ct_entity` traits.

### Workflows

This site follows the "Generate and consume" workflow: nobody edits generated files, and custom logic lives in hand-written traits or feature modules. Pass `--modified=fail` to every `bcg:generate`, so an edit stops the run before it writes anything. [Maintain generated code](https://github.com/drevops/bundle_class_generator/blob/1.x/docs/workflows.md) describes the other workflows.

### Upgrade the generator

A new version of the module can change its templates. The generator merges each file member by member, so the hand-written methods of `MediaInterface` and `AbstractMedia` survive an upgrade.

After you update `drupal/bundle_class_generator`, read its [release notes](https://github.com/drevops/bundle_class_generator/releases), then regenerate both layers:

1. List the files and members that differ from the new templates. `modified` and `conflict` mark code the next steps replace:

    ```bash
    ahoy drush bcg:status
    ```

2. Preview the update, and move any edit you want to keep into a hand-written trait:

    ```bash
    ahoy drush bcg:generate --modified=overwrite --dry-run --diff
    ```

3. Write the files, then rebuild the caches:

    ```bash
    ahoy drush bcg:generate --modified=overwrite
    ```

    ```bash
    ahoy drush cr
    ```

4. Confirm that the code matches the manifests:

    ```bash
    ahoy drush bcg:generate --modified=fail --check
    ```

## Add a site field

Add the field in the administration UI, export the configuration, then [regenerate the bundle classes](#regenerate-the-bundle-classes). Pick the case that matches the field:

- **For a field on 1 bundle**, the generator adds a plain getter and setter to that bundle's class in `do_entity`. A site field on a CivicTheme bundle goes on a `do_entity` override, which the generator creates if the bundle has none yet. Set the method name in `method_names` when the field name doesn't give the right one.
- **For a field on several site bundles**, add a concept to the plan in the `do_entity` manifest before you validate it.
- **For a field that needs no accessor**, add it to `exclude` in the plan in the `do_entity` manifest.

The generated `DoEntityFieldAccessorTest` covers the new methods.

## Add a bundle or an override

Add the bundle in the administration UI, export the configuration, then [regenerate the bundle classes](#regenerate-the-bundle-classes). The generator picks the class to write:

- **For a site bundle**, it writes a class in `do_entity` that extends the `ct_entity` base class, such as `AbstractNode`. The class carries `#[Bundle]`. A clone of `civictheme_page` carries every page field, so it uses the same concepts as `Page`, as `Blog` and `Project` do.
- **For site fields on a CivicTheme bundle**, it writes an override in `do_entity` that extends the `ct_entity` class and carries `#[Bundle]`. `AutomatedList` and `ManualList` are the examples.
- **For a CivicTheme bundle**, it writes the class in `ct_entity` and adds it to the generated `EntityBundleInfoAlterHook`.

Logic that reads only the bundle's own fields goes in a hand-written trait in `do_entity`, such as `ProjectStatusLabelTrait`. List the trait under `bundles` in the plan in the `do_entity` manifest, so the generated class uses it.

The persistent entity cache stores serialized entities with their class name. After you rename or move a bundle class, rebuild the caches right after the deployment, or cached entities fail to load.

## Check field coverage

The coverage report resolves the class each bundle loads as, then lists the accessor and module that cover each field. It parses each method for the field names the method reads:

```bash
ahoy drush bcg:coverage --show=uncovered
```

The report flags 2 kinds of problem:

- **An uncovered field** has no accessor in any module, and isn't in the `exclude` list of a manifest.
- **A stale accessor** reads a field the bundle doesn't carry. In `do_entity` it's an error. In `ct_entity` it's a warning, because the site removed 2 fields CivicTheme ships: `field_c_n_hide_sidebar` from `civictheme_event` and `field_c_b_link_in_mobile_menu` from `civictheme_search`. Getters read a missing field as empty, so pages still render.

Before you commit a field or bundle change, run the coverage report with `--check`. It exits with code 1 on an uncovered field or on a stale accessor in `do_entity`:

```bash
ahoy drush bcg:coverage --check --site-modules=do_entity --show=uncovered
```

## Class diagram

The following diagram shows the node classes of both layers. Regenerate it with `ahoy drush bcg:diagram --format=mermaid --entity-type=node --module=ct_entity,do_entity`.

<details>
<summary>Node bundle classes</summary>

```mermaid
classDiagram
  class Drupal_do_entity_Entity_Node_Blog["Blog"] {
    <<node.blog>>
  }
  class Drupal_ct_entity_Entity_Node_AbstractNode["AbstractNode"] {
    <<ct_entity>>
  }
  class Drupal_ct_entity_Entity_BannerFieldInterface["BannerFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_ComponentsFieldInterface["ComponentsFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_BannerContentFieldInterface["BannerContentFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_HideTagsFieldInterface["HideTagsFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_LastUpdatedFieldInterface["LastUpdatedFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_NodeInterface["NodeInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_PageLayoutFieldInterface["PageLayoutFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_SiteSectionFieldInterface["SiteSectionFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_ThumbnailFieldInterface["ThumbnailFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_SummaryFieldInterface["SummaryFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_TopicsFieldInterface["TopicsFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_VerticalSpacingFieldInterface["VerticalSpacingFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_BannerFieldTrait["BannerFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_BannerContentFieldTrait["BannerContentFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_ComponentsFieldTrait["ComponentsFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_HideTagsFieldTrait["HideTagsFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_LastUpdatedFieldTrait["LastUpdatedFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_PageLayoutFieldTrait["PageLayoutFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_SiteSectionFieldTrait["SiteSectionFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_SummaryFieldTrait["SummaryFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_ThumbnailFieldTrait["ThumbnailFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_TopicsFieldTrait["TopicsFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_VerticalSpacingFieldTrait["VerticalSpacingFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_BundleGuardTrait["BundleGuardTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_FieldTrait["FieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_Alert["Alert"] {
    <<node.civictheme_alert>>
  }
  class Drupal_ct_entity_Entity_DateRangeFieldInterface["DateRangeFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_BodyFieldInterface["BodyFieldInterface"] {
    <<interface>>
  }
  class Drupal_ct_entity_Entity_Node_BodyFieldTrait["BodyFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_DateRangeFieldTrait["DateRangeFieldTrait"] {
    <<trait>>
  }
  class Drupal_ct_entity_Entity_Node_Event["Event"] {
    <<node.civictheme_event>>
  }
  class Drupal_ct_entity_Entity_Node_Page["Page"] {
    <<node.civictheme_page>>
  }
  class Drupal_do_entity_Entity_Node_Project["Project"] {
    <<node.project>>
  }
  class Drupal_do_entity_Entity_Node_ProjectStatusLabelTrait["ProjectStatusLabelTrait"] {
    <<trait>>
  }
  Drupal_ct_entity_Entity_Node_AbstractNode <|-- Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_BannerFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_ComponentsFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_Node_BannerContentFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_Node_HideTagsFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_Node_LastUpdatedFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_Node_NodeInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_Node_PageLayoutFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_Node_SiteSectionFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_Node_ThumbnailFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_SummaryFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_TopicsFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_ct_entity_Entity_VerticalSpacingFieldInterface <|.. Drupal_do_entity_Entity_Node_Blog
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_BannerFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_BannerContentFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_ComponentsFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_HideTagsFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_LastUpdatedFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_PageLayoutFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_SiteSectionFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_SummaryFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_ThumbnailFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_TopicsFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_Node_VerticalSpacingFieldTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_BundleGuardTrait : uses
  Drupal_do_entity_Entity_Node_Blog ..> Drupal_ct_entity_Entity_FieldTrait : uses
  Drupal_ct_entity_Entity_Node_AbstractNode <|-- Drupal_ct_entity_Entity_Node_Alert
  Drupal_ct_entity_Entity_DateRangeFieldInterface <|.. Drupal_ct_entity_Entity_Node_Alert
  Drupal_ct_entity_Entity_Node_BodyFieldInterface <|.. Drupal_ct_entity_Entity_Node_Alert
  Drupal_ct_entity_Entity_Node_NodeInterface <|.. Drupal_ct_entity_Entity_Node_Alert
  Drupal_ct_entity_Entity_Node_Alert ..> Drupal_ct_entity_Entity_Node_BodyFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Alert ..> Drupal_ct_entity_Entity_Node_DateRangeFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Alert ..> Drupal_ct_entity_Entity_BundleGuardTrait : uses
  Drupal_ct_entity_Entity_Node_Alert ..> Drupal_ct_entity_Entity_FieldTrait : uses
  Drupal_ct_entity_Entity_Node_AbstractNode <|-- Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_DateRangeFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_Node_BodyFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_Node_LastUpdatedFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_Node_NodeInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_Node_PageLayoutFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_Node_SiteSectionFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_Node_ThumbnailFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_SummaryFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_TopicsFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_VerticalSpacingFieldInterface <|.. Drupal_ct_entity_Entity_Node_Event
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_BodyFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_DateRangeFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_LastUpdatedFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_PageLayoutFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_SiteSectionFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_SummaryFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_ThumbnailFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_TopicsFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_Node_VerticalSpacingFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_BundleGuardTrait : uses
  Drupal_ct_entity_Entity_Node_Event ..> Drupal_ct_entity_Entity_FieldTrait : uses
  Drupal_ct_entity_Entity_Node_AbstractNode <|-- Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_BannerFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_ComponentsFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_Node_BannerContentFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_Node_HideTagsFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_Node_LastUpdatedFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_Node_NodeInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_Node_PageLayoutFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_Node_SiteSectionFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_Node_ThumbnailFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_SummaryFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_TopicsFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_VerticalSpacingFieldInterface <|.. Drupal_ct_entity_Entity_Node_Page
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_BannerFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_BannerContentFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_ComponentsFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_HideTagsFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_LastUpdatedFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_PageLayoutFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_SiteSectionFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_SummaryFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_ThumbnailFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_TopicsFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_Node_VerticalSpacingFieldTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_BundleGuardTrait : uses
  Drupal_ct_entity_Entity_Node_Page ..> Drupal_ct_entity_Entity_FieldTrait : uses
  Drupal_ct_entity_Entity_Node_AbstractNode <|-- Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_BannerFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_ComponentsFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_Node_BannerContentFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_Node_HideTagsFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_Node_LastUpdatedFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_Node_NodeInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_Node_PageLayoutFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_Node_SiteSectionFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_Node_ThumbnailFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_SummaryFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_TopicsFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_ct_entity_Entity_VerticalSpacingFieldInterface <|.. Drupal_do_entity_Entity_Node_Project
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_BannerFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_BannerContentFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_ComponentsFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_HideTagsFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_LastUpdatedFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_PageLayoutFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_SiteSectionFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_SummaryFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_ThumbnailFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_TopicsFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_Node_VerticalSpacingFieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_BundleGuardTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_ct_entity_Entity_FieldTrait : uses
  Drupal_do_entity_Entity_Node_Project ..> Drupal_do_entity_Entity_Node_ProjectStatusLabelTrait : uses
```

</details>

## Related

- [Content types](content-types.md) - adding custom node bundles
- [Development](development.md) - coding agreements
- [Testing](testing.md) - PHPUnit and Behat conventions
