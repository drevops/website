<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the image position fields of paragraphs.
 *
 * Implements ImagePositionFieldInterface by reading 'field_c_p_image_position'.
 */
trait ImagePositionFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getImagePosition(): ?string {
    return $this->getFieldString('field_c_p_image_position');
  }

  /**
   * {@inheritdoc}
   */
  public function setImagePosition(?string $value): static {
    $this->set('field_c_p_image_position', $value);

    return $this;
  }

}
