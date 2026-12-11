<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Attribute;

/**
 * Names the field a bundle class method reads or writes.
 *
 * The attribute has no behaviour. Coverage, diagram and migration reports
 * read its arguments through reflection.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final readonly class ReadsField {

  public function __construct(
    public string $fieldName,
  ) {}

}
