<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see AddressFieldInterface} methods.
 */
trait AddressFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getAddress(): ?string {
    return $this->getFieldString('field_c_p_address');
  }

  /**
   * {@inheritdoc}
   */
  public function setAddress(?string $value): static {
    $this->set('field_c_p_address', $value);

    return $this;
  }

}
