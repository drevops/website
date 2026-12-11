<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

/**
 * Groups fields that several bundles share under 1 interface.
 */
final class Concept {

  /**
   * The scope of a concept that more than 1 entity type carries.
   */
  public const string SHARED = 'shared';

  /**
   * Constructs the concept.
   *
   * @param string $name
   *   The concept name, such as 'Banner'.
   * @param string $scope
   *   'shared' for the root namespace, or the entity type ID whose namespace
   *   holds the interface.
   * @param string $description
   *   The noun phrase the docblocks use, such as 'banner appearance'.
   * @param array<string, array<string, string>> $methods
   *   Field names keyed by method name and then by entity type ID.
   */
  public function __construct(
    public readonly string $name,
    public readonly string $scope,
    public readonly string $description,
    public readonly array $methods,
  ) {}

  /**
   * Gets the entity types the concept covers, in first-use order.
   *
   * @return list<string>
   *   The entity type IDs.
   */
  public function entityTypes(): array {
    $entity_types = [];

    foreach ($this->methods as $by_type) {
      foreach (array_keys($by_type) as $entity_type_id) {
        $entity_types[$entity_type_id] = TRUE;
      }
    }

    return array_map(strval(...), array_keys($entity_types));
  }

  /**
   * Gets the default description of a concept name.
   */
  public static function defaultDescription(string $name): string {
    return mb_strtolower(trim((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $name)));
  }

}
