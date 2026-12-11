<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_subtitle'.
 */
interface SubtitleFieldInterface {

  /**
   * Gets the 'Subtitle' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getSubtitle(): ?string;

  /**
   * Sets the 'Subtitle' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setSubtitle(?string $value): static;

}
