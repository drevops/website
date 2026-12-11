<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

/**
 * Describes a bundle and the configurable fields it carries.
 */
final class Bundle {

  /**
   * Constructs the description.
   *
   * @param string $entityType
   *   The entity type ID.
   * @param string $name
   *   The bundle machine name.
   * @param string $label
   *   The bundle label.
   * @param list<string> $fields
   *   The field names, sorted.
   */
  public function __construct(
    public readonly string $entityType,
    public readonly string $name,
    public readonly string $label,
    public readonly array $fields,
  ) {}

  /**
   * Gets the key identifying the bundle across entity types.
   */
  public function key(): string {
    return $this->entityType . '.' . $this->name;
  }

}
