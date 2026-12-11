<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Entity\Node;

/**
 * Defines the subtitle fields of content items.
 *
 * @generated bundle_class_generator
 */
interface SubtitleFieldInterface {

  /**
   * Gets the '[TEST] Subtitle' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getSubtitle(): ?string;

  /**
   * Sets the '[TEST] Subtitle' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setSubtitle(?string $value): static;

}
