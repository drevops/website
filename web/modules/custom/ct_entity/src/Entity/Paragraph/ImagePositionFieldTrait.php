<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the image position fields of paragraphs.
 *
 * Implements ImagePositionFieldInterface by reading 'field_c_p_image_position'.
 *
 * @generated bundle_class_generator
 */
trait ImagePositionFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_image_position')]
  public function getImagePosition(): ?string {
    return $this->getFieldString('field_c_p_image_position');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_image_position')]
  public function setImagePosition(?string $value): static {
    $this->set('field_c_p_image_position', $value);

    return $this;
  }

}
