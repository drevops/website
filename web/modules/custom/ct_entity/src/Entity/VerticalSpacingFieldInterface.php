<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

/**
 * Defines the vertical spacing fields of content items and paragraphs.
 *
 * @generated bundle_class_generator
 */
interface VerticalSpacingFieldInterface {

  /**
   * Gets the 'Vertical spacing' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getVerticalSpacing(): ?string;

  /**
   * Sets the 'Vertical spacing' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setVerticalSpacing(?string $value): static;

}
