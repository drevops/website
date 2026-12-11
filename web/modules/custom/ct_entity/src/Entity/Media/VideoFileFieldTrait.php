<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;

/**
 * Provides the {@see VideoFileFieldInterface} methods.
 */
trait VideoFileFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getVideoFile(): ?FileInterface {
    $entity = $this->getFieldReferencedEntity('field_c_m_video_file');

    return $entity instanceof FileInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setVideoFile(?FileInterface $value): static {
    $this->set('field_c_m_video_file', $value);

    return $this;
  }

}
