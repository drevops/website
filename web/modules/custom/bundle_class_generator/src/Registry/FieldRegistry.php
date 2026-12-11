<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

/**
 * Lists the bundles of some entity types with the fields they carry.
 */
final class FieldRegistry {

  /**
   * The entity types, keyed by ID.
   *
   * @var array<string, \Drupal\bundle_class_generator\Registry\EntityTypeInfo>
   */
  protected array $entityTypes = [];

  /**
   * The bundles, keyed by entity type ID and bundle.
   *
   * @var array<string, array<string, \Drupal\bundle_class_generator\Registry\Bundle>>
   */
  protected array $bundles = [];

  /**
   * The fields, keyed by entity type ID and field name.
   *
   * @var array<string, array<string, \Drupal\bundle_class_generator\Registry\Field>>
   */
  protected array $fields = [];

  /**
   * Constructs the registry.
   *
   * @param list<\Drupal\bundle_class_generator\Registry\EntityTypeInfo> $entity_types
   *   The entity types.
   * @param list<\Drupal\bundle_class_generator\Registry\Bundle> $bundles
   *   The bundles.
   * @param list<\Drupal\bundle_class_generator\Registry\Field> $fields
   *   The fields at least 1 bundle carries.
   */
  public function __construct(array $entity_types, array $bundles, array $fields) {
    foreach ($entity_types as $entity_type) {
      $this->entityTypes[$entity_type->id] = $entity_type;
      $this->bundles[$entity_type->id] = [];
      $this->fields[$entity_type->id] = [];
    }

    foreach ($bundles as $bundle) {
      $this->bundles[$bundle->entityType][$bundle->name] = $bundle;
    }

    foreach ($fields as $field) {
      $this->fields[$field->entityType][$field->name] = $field;
    }

    ksort($this->entityTypes);
    ksort($this->bundles);
    ksort($this->fields);

    foreach (array_keys($this->bundles) as $entity_type_id) {
      ksort($this->bundles[$entity_type_id]);
      ksort($this->fields[$entity_type_id]);
    }
  }

  /**
   * Gets the entity types.
   *
   * @return array<string, \Drupal\bundle_class_generator\Registry\EntityTypeInfo>
   *   The entity types, keyed by ID.
   */
  public function entityTypes(): array {
    return $this->entityTypes;
  }

  /**
   * Gets an entity type.
   *
   * @throws \InvalidArgumentException
   *   When the registry does not cover the entity type.
   */
  public function entityType(string $entity_type_id): EntityTypeInfo {
    return $this->entityTypes[$entity_type_id] ?? throw new \InvalidArgumentException(sprintf('The registry does not cover entity type %s.', $entity_type_id));
  }

  /**
   * Gets the bundles of 1 entity type, or of every entity type.
   *
   * @return list<\Drupal\bundle_class_generator\Registry\Bundle>
   *   The bundles, sorted by entity type and bundle.
   */
  public function bundles(?string $entity_type_id = NULL): array {
    $bundles = $entity_type_id === NULL ? $this->bundles : [$entity_type_id => $this->bundles[$entity_type_id] ?? []];

    return array_merge(...array_map(array_values(...), array_values($bundles)));
  }

  /**
   * Gets a bundle.
   */
  public function bundle(string $entity_type_id, string $bundle): ?Bundle {
    return $this->bundles[$entity_type_id][$bundle] ?? NULL;
  }

  /**
   * Gets the fields of 1 entity type, or of every entity type.
   *
   * @return list<\Drupal\bundle_class_generator\Registry\Field>
   *   The fields, sorted by entity type and field name.
   */
  public function fields(?string $entity_type_id = NULL): array {
    $fields = $entity_type_id === NULL ? $this->fields : [$entity_type_id => $this->fields[$entity_type_id] ?? []];

    return array_merge(...array_map(array_values(...), array_values($fields)));
  }

  /**
   * Gets a field.
   */
  public function field(string $entity_type_id, string $field_name): ?Field {
    return $this->fields[$entity_type_id][$field_name] ?? NULL;
  }

  /**
   * Groups the fields that sit on exactly the same set of bundles.
   *
   * @return list<array{entity_type: string, bundles: list<string>, fields: list<string>}>
   *   The groups, sorted by entity type, then by bundle count descending and
   *   then by the first field name.
   */
  public function groups(): array {
    $groups = [];

    foreach ($this->fields() as $field) {
      $key = $field->entityType . ':' . implode(',', $field->bundles);
      $groups[$key] ??= ['entity_type' => $field->entityType, 'bundles' => $field->bundles, 'fields' => []];
      $groups[$key]['fields'][] = $field->name;
    }

    $groups = array_values($groups);
    $key = static fn(array $group): array => [$group['entity_type'], -count($group['bundles']), $group['fields'][0]];
    usort($groups, static fn(array $a, array $b): int => $key($a) <=> $key($b));

    return $groups;
  }

}
