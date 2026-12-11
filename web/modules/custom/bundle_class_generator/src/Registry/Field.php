<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

/**
 * Describes a configurable field and the bundles that carry it.
 */
final class Field {

  /**
   * Constructs the description.
   *
   * @param string $entityType
   *   The entity type ID.
   * @param string $name
   *   The field name.
   * @param string $label
   *   The label of the field on the first bundle carrying it.
   * @param string $type
   *   The field storage type, such as 'string' or 'entity_reference'.
   * @param int $cardinality
   *   The storage cardinality, -1 for unlimited.
   * @param string|null $targetType
   *   The entity type a reference field points at, or NULL.
   * @param class-string|null $targetInterface
   *   The interface of the target entity type, or NULL when unknown.
   * @param list<string> $bundles
   *   The bundles carrying the field, sorted.
   */
  public function __construct(
    public readonly string $entityType,
    public readonly string $name,
    public readonly string $label,
    public readonly string $type,
    public readonly int $cardinality,
    public readonly ?string $targetType,
    public readonly ?string $targetInterface,
    public readonly array $bundles,
  ) {}

  /**
   * Gets the key identifying the field across entity types.
   */
  public function key(): string {
    return $this->entityType . '.' . $this->name;
  }

}
