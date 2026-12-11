<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Defines a media item with 'field_c_m_oembed_video'.
 */
interface OembedVideoFieldInterface {

  /**
   * Gets the 'Remote video URL' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getOembedVideo(): ?string;

  /**
   * Sets the 'Remote video URL' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setOembedVideo(?string $value): static;

}
