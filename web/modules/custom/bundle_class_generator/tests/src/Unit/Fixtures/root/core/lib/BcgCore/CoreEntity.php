<?php

declare(strict_types=1);

namespace BcgCore;

/**
 * Stands in for a core entity class that bundle classes extend.
 */
abstract class CoreEntity implements CoreEntityInterface {

  use CoreTrait;

  /**
   * Constructs the entity.
   *
   * @param array<string, mixed> $values
   *   The field values, keyed by field name.
   */
  public function __construct(
    protected array $values = [],
  ) {}

  /**
   * {@inheritdoc}
   */
  public function get(string $field_name): mixed {
    return $this->values[$field_name] ?? NULL;
  }

  /**
   * Sets the value of a field.
   */
  public function set(string $field_name, mixed $value): static {
    $this->values[$field_name] = $value;

    return $this;
  }

  /**
   * Checks whether the entity carries a field.
   */
  public function hasField(string $field_name): bool {
    return array_key_exists($field_name, $this->values);
  }

  /**
   * Gets a field value as a property.
   */
  public function __get(string $name): mixed {
    return $this->get($name);
  }

}
