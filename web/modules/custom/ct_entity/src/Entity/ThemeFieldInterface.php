<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

/**
 * Defines the component theme fields of content blocks and paragraphs.
 *
 * @generated bundle_class_generator
 */
interface ThemeFieldInterface {

  /**
   * Gets the 'Theme' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getComponentTheme(): ?string;

  /**
   * Sets the 'Theme' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setComponentTheme(?string $value): static;

}
