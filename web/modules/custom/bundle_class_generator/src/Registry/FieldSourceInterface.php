<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

/**
 * Reads bundles and fields into a registry.
 */
interface FieldSourceInterface {

  /**
   * Reads the bundles and fields of some entity types.
   *
   * @param list<string> $entity_type_ids
   *   The entity type IDs.
   *
   * @throws \RuntimeException
   *   When the source cannot be read.
   * @throws \InvalidArgumentException
   *   When an entity type does not exist.
   */
  public function read(array $entity_type_ids): FieldRegistry;

}
