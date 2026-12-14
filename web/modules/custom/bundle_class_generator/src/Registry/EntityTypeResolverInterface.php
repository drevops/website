<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

/**
 * Describes entity types and the interfaces of reference targets.
 */
interface EntityTypeResolverInterface {

  /**
   * Describes an entity type.
   *
   * @throws \InvalidArgumentException
   *   When the entity type does not exist.
   */
  public function entityType(string $entity_type_id): EntityTypeInfo;

  /**
   * Gets the interface generated code type-hints for a reference target.
   *
   * @return class-string|null
   *   The interface, or NULL when the entity type does not exist.
   */
  public function targetInterface(string $entity_type_id): ?string;

}
