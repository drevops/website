<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\file\FileInterface;

/**
 * Bundle class for the 'Video' media type.
 *
 * @generated bundle_class_generator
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
  #[ReadsField('field_c_m_video_file')]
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
  #[ReadsField('field_c_m_video_file')]
  public function setVideoFile(?FileInterface $value): static {
    $this->set('field_c_m_video_file', $value);

    return $this;
  }

}
