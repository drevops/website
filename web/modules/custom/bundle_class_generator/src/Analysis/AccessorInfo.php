<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Analysis;

/**
 * A method that reads or writes a field, and where it is declared.
 */
final readonly class AccessorInfo {

  /**
   * Constructs the description.
   *
   * @param string $method
   *   The method name.
   * @param string $field
   *   The field name.
   * @param class-string $declarer
   *   The class or trait declaring the method.
   * @param string $module
   *   The module of the declarer.
   * @param bool $marked
   *   Whether a #[ReadsField] marker names the field, rather than parsing.
   */
  public function __construct(
    public string $method,
    public string $field,
    public string $declarer,
    public string $module,
    public bool $marked,
  ) {}

}
