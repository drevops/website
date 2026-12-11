<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Defines a media item with 'field_c_m_caption'.
 */
interface CaptionFieldInterface {

  /**
   * Gets the 'Caption' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getCaption(): ?string;

  /**
   * Sets the 'Caption' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setCaption(?string $value): static;

}
