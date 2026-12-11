<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

/**
 * Defines the summary fields of content items and paragraphs.
 *
 * @generated bundle_class_generator
 */
interface SummaryFieldInterface {

  /**
   * Gets the 'Summary' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getSummaryText(): ?string;

  /**
   * Sets the 'Summary' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setSummaryText(?string $value): static;

}
