<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;

/**
 * Provides the {@see AudioFileFieldInterface} methods.
 */
trait AudioFileFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getAudioFile(): ?FileInterface {
    $entity = $this->getFieldReferencedEntity('field_c_m_audio_file');

    return $entity instanceof FileInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setAudioFile(?FileInterface $value): static {
    $this->set('field_c_m_audio_file', $value);

    return $this;
  }

}
