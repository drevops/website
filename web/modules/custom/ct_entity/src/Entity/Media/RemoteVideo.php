<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Bundle class for the 'Remote video' media type.
 *
 * @generated bundle_class_generator
 */
class RemoteVideo extends AbstractMedia implements MediaTagsFieldInterface, TranscriptFieldInterface {

  use MediaTagsFieldTrait;
  use TranscriptFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_remote_video';

  /**
   * Gets the 'Remote video URL' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_m_oembed_video')]
  public function getOembedVideo(): ?string {
    return $this->getFieldString('field_c_m_oembed_video');
  }

  /**
   * Sets the 'Remote video URL' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_m_oembed_video')]
  public function setOembedVideo(?string $value): static {
    $this->set('field_c_m_oembed_video', $value);

    return $this;
  }

}
