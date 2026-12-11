<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\file\FileInterface;

/**
 * Bundle class for the 'Audio' media type.
 *
 * @generated bundle_class_generator
 */
class Audio extends AbstractMedia implements MediaTagsFieldInterface {

  use MediaTagsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_audio';

  /**
   * Gets the entity 'File' references.
   *
   * @return \Drupal\file\FileInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  #[ReadsField('field_c_m_audio_file')]
  public function getAudioFile(): ?FileInterface {
    $entity = $this->getFieldReferencedEntity('field_c_m_audio_file');

    return $entity instanceof FileInterface ? $entity : NULL;
  }

  /**
   * Sets the entity 'File' references.
   *
   * @param \Drupal\file\FileInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  #[ReadsField('field_c_m_audio_file')]
  public function setAudioFile(?FileInterface $value): static {
    $this->set('field_c_m_audio_file', $value);

    return $this;
  }

}
