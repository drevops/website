<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

use Drupal\bundle_class_generator\Registry\Field;

/**
 * Pairs a field with the getter and setter that read and write it.
 */
final readonly class Accessor {

  /**
   * Constructs the accessor.
   *
   * @param \Drupal\bundle_class_generator\Registry\Field $field
   *   The field.
   * @param string $method
   *   The method name base, such as 'BannerType' for getBannerType().
   * @param string $kind
   *   The accessor kind.
   * @param string|null $idGetter
   *   The method name base of the target ID getter, or NULL.
   */
  public function __construct(
    public Field $field,
    public string $method,
    public string $kind,
    public ?string $idGetter = NULL,
  ) {}

}
