<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;

/**
 * Bundle class for the 'Video' media type.
 */
class Video extends AbstractMedia implements MediaTagsFieldInterface, TranscriptFieldInterface {

  use MediaTagsFieldTrait;
  use TranscriptFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_video';

  /**
   * Gets the entity 'Video file' references.
   *
   * @return \Drupal\file\FileInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getVideoFile(): ?FileInterface {
    $entity = $this->getFieldReferencedEntity('field_c_m_video_file');

    return $entity instanceof FileInterface ? $entity : NULL;
  }

  /**
   * Sets the entity 'Video file' references.
   *
   * @param \Drupal\file\FileInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setVideoFile(?FileInterface $value): static {
    $this->set('field_c_m_video_file', $value);

    return $this;
  }

}
