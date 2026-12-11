<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see LocationFieldInterface} methods.
 */
trait LocationFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getLocation(): ?string {
    return $this->getFieldString('field_c_p_location');
  }

  /**
   * {@inheritdoc}
   */
  public function setLocation(?string $value): static {
    $this->set('field_c_p_location', $value);

    return $this;
  }

}
