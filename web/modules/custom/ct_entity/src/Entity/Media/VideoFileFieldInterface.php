<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;

/**
 * Defines a media item with 'field_c_m_video_file'.
 */
interface VideoFileFieldInterface {

  /**
   * Gets the entity 'Video file' references.
   *
   * @return \Drupal\file\FileInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getVideoFile(): ?FileInterface;

  /**
   * Sets the entity 'Video file' references.
   *
   * @param \Drupal\file\FileInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setVideoFile(?FileInterface $value): static;

}
