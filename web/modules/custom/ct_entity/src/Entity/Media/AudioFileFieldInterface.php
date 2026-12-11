<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;

/**
 * Defines a media item with 'field_c_m_audio_file'.
 */
interface AudioFileFieldInterface {

  /**
   * Gets the entity 'File' references.
   *
   * @return \Drupal\file\FileInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getAudioFile(): ?FileInterface;

  /**
   * Sets the entity 'File' references.
   *
   * @param \Drupal\file\FileInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setAudioFile(?FileInterface $value): static;

}
