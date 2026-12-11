<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ImagePositionFieldInterface} methods.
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
