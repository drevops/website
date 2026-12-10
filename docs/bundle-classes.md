# Bundle classes

Every node, media, paragraph and content block bundle on this site loads as its own PHP class, called a bundle class. Custom code reads and writes fields through typed methods on these classes instead of calling `get('field_...')`. Read this page before you add a field, add a bundle or write code that reads a field.

## How the classes fit together

Each field that custom code uses has 2 files, an interface and a trait:

- `<Name>FieldInterface` declares the getter and setter, such as `getTopics()` and `setTopics()`. Its docblock names the field it covers: `Defines a node with 'field_c_n_topics'.`
- `<Name>FieldTrait` implements those methods with the typed readers in `Drupal\do_base\Entity\FieldTrait`.

A bundle class extends the base class for its entity type, implements the interface of every field its bundle carries and uses the matching traits. Its `BUNDLE` constant holds the bundle's machine name.

The following table lists where each part lives:

| Entity type | Namespace | Base class | Shared interface |
|---|---|---|---|
| Node | `Drupal\do_base\Entity\Node` | `AbstractNode` | `NodeInterface` |
| Media | `Drupal\do_base\Entity\Media` | `AbstractMedia` | `MediaInterface`, which adds `getSourceFieldName()` and `getSourceFile()` |
| Paragraph | `Drupal\do_base\Entity\Paragraph` | `AbstractParagraph` | `ParagraphInterface` |
| Content block | `Drupal\do_base\Entity\BlockContent` | `AbstractBlockContent` | `BlockContentInterface` |

Each bundle class carries the core `#[Bundle]` attribute, which names its entity type and bundle:

```php
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Blog extends AbstractNode implements ShowTocFieldInterface {
```

Core finds every class with this attribute under a module's `src/Entity` directory, subdirectories included, so no hook registers the classes. The `package` media type's class lives in its own module, as `Drupal\do_package\Entity\Media\Package`.

A base class throws a `LogicException` when a subclass leaves `BUNDLE` unset.

## Read a field

Check the field interface, then call the getter. The interface check replaces both the bundle comparison and the `hasField()` guard:

```php
if ($node instanceof TopicsFieldInterface) {
  $terms = $node->getTopics();
}
```

Check the concrete bundle class only when the code needs several fields of 1 bundle, such as `Project` in `project.inc` or `AutomatedList` in `do_feed`.

Getters return typed values. An empty field returns `NULL` from a single-value getter, an empty array from a multi-value getter and `FALSE` from a boolean getter. A reference getter returns only entities of its own type and drops a target that no longer exists. A getter for a field missing from the bundle returns the same empty value, so deleting a field from configuration ahead of the code that reads it leaves pages rendering. Setters still throw for a missing field.

2 getters are named differently from their fields:

- On paragraphs, `getSummaryText()` reads `field_c_p_summary`, because `Paragraph::getSummary()` already exists.
- On `Project`, `getProjectStatus()` reads `field_do_n_status`. `getProjectStatusLabel()` returns the label of the stored key.

## Render referenced entities in the theme

Reference getters skip access checks, so the theme passes their result through `_drevops_viewable_entities()` or `_drevops_viewable_entity()` in `web/themes/custom/drevops/includes/fields.inc`:

```php
$terms = _drevops_viewable_entities($node->getTopics(), $variables);
```

Both helpers drop entities the current user can't view. They add each entity and its access result to the cacheability of `$variables`, so renaming a referenced term invalidates every page that shows it.

## Add a field

To give custom code access to a field:

1. Create `<Name>FieldInterface.php` in the namespace of the field's entity type. Name the field in its docblock in the form `Defines a <entity> with '<field_name>'.`, because `BundleClassConfigTest` reads the field name from that line.
2. Create `<Name>FieldTrait.php` next to it. Read the field with the `FieldTrait` reader for its type: `getFieldString()`, `getFieldStrings()`, `getFieldInteger()`, `getFieldBoolean()`, `getFieldTargetIds()`, `getFieldLinks()`, `getFieldReferencedEntity()` or `getFieldReferencedEntities()`.
3. Implement the interface and use the trait in every bundle class whose bundle carries the field.
4. Add a getter case and a setter case to `do_base/tests/src/Unit/Entity/FieldAccessorTest.php`.

## Add a bundle

To give a new bundle its class:

1. Create the bundle class in the namespace of its entity type. Extend the base class, implement the field interfaces of the fields the bundle carries and set `BUNDLE` to the machine name.
2. Add the `#[Bundle]` attribute with the entity type ID and `bundle: self::BUNDLE`.
3. Rebuild the caches, so core discovers the class:

    ```bash
    ahoy drush cr
    ```

## What keeps the classes in step with configuration

`do_base/tests/src/Unit/Entity/BundleClassConfigTest.php` compares the classes with the exported configuration in `config/default`. It fails in these cases:

- An exported bundle has no class with a `#[Bundle]` attribute, or an attribute names a bundle that isn't exported.
- A bundle carries a field whose interface its class doesn't implement.
- A class implements a field interface whose field its bundle doesn't carry.

Run it after you change a bundle or a field:

```bash
ahoy test-unit --filter BundleClassConfigTest
```

## Related

- [Content types](content-types.md) - adding custom node bundles
- [Development](development.md) - coding agreements
- [Testing](testing.md) - PHPUnit and Behat conventions
