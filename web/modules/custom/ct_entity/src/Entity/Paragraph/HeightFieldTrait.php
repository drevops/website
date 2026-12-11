<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see HeightFieldInterface} methods.
 */
trait HeightFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getHeight(): ?string {
    return $this->getFieldString('field_c_p_height');
  }

  /**
   * {@inheritdoc}
   */
  public function setHeight(?string $value): static {
    $this->set('field_c_p_height', $value);

    return $this;
  }

}
