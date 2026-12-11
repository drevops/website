<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Traits;

use Drupal\bundle_class_generator\Plan\Concept;
use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Registry\Bundle;
use Drupal\bundle_class_generator\Registry\EntityTypeInfo;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\bundle_class_generator\Registry\FieldRegistry;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\ParagraphInterface;

/**
 * Builds registries, layers and concepts for unit tests.
 */
trait PlanFixtureTrait {

  /**
   * Gets the node entity type description.
   */
  protected static function nodeType(): EntityTypeInfo {
    return new EntityTypeInfo('node', 'Node', Node::class, 'content item', 'content type', 'node.type', NodeInterface::class);
  }

  /**
   * Gets the paragraph entity type description.
   */
  protected static function paragraphType(): EntityTypeInfo {
    return new EntityTypeInfo('paragraph', 'Paragraph', Paragraph::class, 'paragraph', 'paragraph type', 'paragraphs.paragraphs_type', ParagraphInterface::class);
  }

  /**
   * Describes a field.
   *
   * @param string $key
   *   The field key, such as 'node.field_title'.
   * @param string $type
   *   The storage type.
   * @param list<string> $bundles
   *   The bundles carrying the field.
   * @param int $cardinality
   *   The storage cardinality.
   * @param class-string|null $target_interface
   *   The reference target interface.
   * @param string|null $label
   *   The label, derived from the field name when NULL.
   */
  protected static function field(string $key, string $type, array $bundles, int $cardinality = 1, ?string $target_interface = NULL, ?string $label = NULL): Field {
    [$entity_type, $name] = explode('.', $key);
    $label ??= ucfirst(str_replace('_', ' ', (string) preg_replace('/^field_/', '', $name)));
    sort($bundles);

    return new Field($entity_type, $name, $label, $type, $cardinality, $target_interface === NULL ? NULL : 'target', $target_interface, $bundles);
  }

  /**
   * Builds a registry whose bundles are derived from the fields.
   *
   * @param list<\Drupal\bundle_class_generator\Registry\EntityTypeInfo> $entity_types
   *   The entity types.
   * @param list<\Drupal\bundle_class_generator\Registry\Field> $fields
   *   The fields.
   * @param list<string> $empty_bundles
   *   Keys of bundles that carry no field, such as 'node.landing'.
   */
  protected static function registry(array $entity_types, array $fields, array $empty_bundles = []): FieldRegistry {
    $bundle_fields = [];

    foreach ($empty_bundles as $key) {
      $bundle_fields[$key] = [];
    }

    foreach ($fields as $field) {
      foreach ($field->bundles as $bundle) {
        $bundle_fields[$field->entityType . '.' . $bundle][] = $field->name;
      }
    }

    $bundles = [];

    foreach ($bundle_fields as $key => $names) {
      [$entity_type, $name] = explode('.', $key);
      sort($names);
      $bundles[] = new Bundle($entity_type, $name, ucfirst(str_replace('_', ' ', $name)), $names);
    }

    return new FieldRegistry($entity_types, $bundles, $fields);
  }

  /**
   * Builds a layer of a module whose root namespace is <module>\Entity.
   *
   * @param string $module
   *   The module.
   * @param array<string, list<string>> $entity_types
   *   Field name prefixes, keyed by entity type ID.
   * @param array<string, mixed> $options
   *   Further constructor arguments, keyed by parameter name.
   */
  protected static function layer(string $module, array $entity_types, array $options = []): Layer {
    $arguments = array_merge([
      'module' => $module,
      'namespace' => 'Drupal\\' . $module . '\\Entity',
      'source' => Layer::SOURCE_DIR,
      'sourceDir' => NULL,
      'registration' => Layer::REGISTRATION_FILL_IN,
      'entityTypes' => $entity_types,
    ], $options);

    return new Layer(...$arguments);
  }

  /**
   * Builds a concept with a default description.
   *
   * @param string $name
   *   The concept name.
   * @param string $scope
   *   The scope.
   * @param array<string, array<string, string>> $methods
   *   Field names keyed by method name and then by entity type ID.
   */
  protected static function concept(string $name, string $scope, array $methods): Concept {
    return new Concept($name, $scope, Concept::defaultDescription($name), $methods);
  }

}
