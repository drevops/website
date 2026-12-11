<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see AlertTypeFieldInterface} methods.
 */
trait AlertTypeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getAlertType(): ?string {
    return $this->getFieldString('field_c_n_alert_type');
  }

  /**
   * {@inheritdoc}
   */
  public function setAlertType(?string $value): static {
    $this->set('field_c_n_alert_type', $value);

    return $this;
  }

}
