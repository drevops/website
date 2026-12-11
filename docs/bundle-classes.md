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

An interface that more than 1 entity type implements sits in `Drupal\ct_entity\Entity`. `BannerFieldInterface` covers pages and the banner block, and `SummaryFieldInterface` covers nodes and card paragraphs. An interface for 1 entity type sits in that type's namespace, such as `Node\PageLayoutFieldInterface`. Each trait names the fields it reads in its docblock, as in `Implements \Drupal\ct_entity\Entity\TopicsFieldInterface by reading 'field_c_n_topics'.`, because the config tests read field names from there.

A script generates the `ct_entity` interfaces, traits and bundle classes from CivicTheme's `config/install`. Only `Paragraph\ImageFieldInterface` and its trait are written by hand.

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

## Regenerate the CivicTheme layer

After a CivicTheme upgrade, regenerate `ct_entity` from the new `config/install`:

```bash
ahoy drush php:script web/modules/custom/ct_entity/scripts/generate.php
```

The script rewrites every generated interface, trait and bundle class as well as `tests/src/Unit/CivicthemeFieldAccessorTest.php`. Edit `scripts/CtEntityGenerator.php` or `scripts/CivicthemeFieldAccessorTest.php.tpl` instead of the generated files. `CtEntityGeneratorTest` fails when a committed file differs from what the script writes, so a hand edit or a missed regeneration shows up in the unit tests.

`CtEntityGenerator::CONCEPTS` lists every concept with its fields per entity type. The script stops with an error when the configuration and that list disagree, or when it can't map a field:

- A field more than 1 bundle carries is in no concept. Add it to `CONCEPTS`.
- A concept names a field CivicTheme no longer ships, or a bundle carries only part of a concept. Update the concept in `CONCEPTS`.
- A concept reads fields of different types on different entity types. Split it into separate concepts.
- A getter or setter would replace a method of the core entity class. Give it another name in `CONCEPTS`.
- A field has a type or a reference target the script can't map. Add it to `CtEntityGenerator::kind()` or `CtEntityGenerator::TARGETS`.

Review the diff, then bring `EntityBundleInfoAlterHook::CLASSES` in line with the new bundles:

- Add each new bundle class to `CLASSES`.
- For a bundle or field CivicTheme dropped, the script leaves the old file in place. Remove the custom code that uses its class or interface, then delete the file and any `CLASSES` entry for it.

## Add a site field

A site field lives in `do_entity`. Read it with the `FieldTrait` reader for its type: `getFieldString()`, `getFieldStrings()`, `getFieldInteger()`, `getFieldBoolean()`, `getFieldDate()`, `getFieldTargetIds()`, `getFieldLinks()`, `getFieldReferencedEntity()` or `getFieldReferencedEntities()`. Then pick the case that matches the field:

- **For a field on 1 bundle**, add its getter and setter to that bundle's class in `do_entity`. A site field on a CivicTheme bundle goes on that bundle's `do_entity` override. Create the override if the bundle has none yet, as described in the next section.
- **For a field on several site bundles**, create `<Concept>FieldInterface.php` and `<Concept>FieldTrait.php` in the sub-namespace of the field's entity type, such as `Entity/Paragraph`. Name the field in the trait docblock, as in `Implements <Concept>FieldInterface by reading '<field_name>'.`, because the config tests read field names from there. Implement the interface and use the trait in every class whose bundle carries the field.

Add a getter case and a setter case to `do_entity/tests/src/Unit/FieldAccessorTest.php`.

## Add a bundle or an override

Pick the case that matches the bundle:

- **For a site bundle**, create the class in `do_entity`. Extend the `ct_entity` base class, such as `AbstractNode`, set `BUNDLE` and add `#[Bundle(entityType: '<type>', bundle: self::BUNDLE)]`. Implement the interface and use the trait of every shared CivicTheme field the bundle carries. A clone of `civictheme_page` uses the same set as `Page`, as `Blog` and `Project` do.
- **For site fields on a CivicTheme bundle**, create an override in `do_entity` that extends the `ct_entity` class and carries `#[Bundle]`. `AutomatedList` and `ManualList` are the examples.
- **For a CivicTheme bundle**, regenerate the CivicTheme layer, then add the new class to `EntityBundleInfoAlterHook::CLASSES`.

Then rebuild the caches, so core discovers the class:

```bash
ahoy drush cr
```

The persistent entity cache stores serialized entities with their class name. After you rename or move a bundle class, rebuild the caches right after the deployment, or cached entities fail to load.

## What keeps the layers in step with configuration

2 unit tests compare the classes with configuration:

- `ct_entity/tests/src/Unit/CivicthemeConfigTest.php` checks the `ct_entity` classes against CivicTheme's own `config/install`. Every CivicTheme bundle needs a class, and each class reads exactly the fields CivicTheme ships on it, through its traits and plain methods.
- `do_entity/tests/src/Unit/BundleClassConfigTest.php` checks the class each bundle resolves to against `config/default`. Every exported bundle needs a class. A field that any class reads through a trait must be read by every bundle that carries it. Site code that reads a field the bundle lacks fails the test, while CivicTheme code reading a field the site removed is allowed.

Run them after you change a bundle or a field:

```bash
ahoy test-unit --filter ConfigTest
```

## Related

- [Content types](content-types.md) - adding custom node bundles
- [Development](development.md) - coding agreements
- [Testing](testing.md) - PHPUnit and Behat conventions
