<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see AlertPageVisibilityFieldInterface} methods.
 */
trait AlertPageVisibilityFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getAlertPageVisibility(): ?string {
    return $this->getFieldString('field_c_n_alert_page_visibility');
  }

  /**
   * {@inheritdoc}
   */
  public function setAlertPageVisibility(?string $value): static {
    $this->set('field_c_n_alert_page_visibility', $value);

    return $this;
  }

}
