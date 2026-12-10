<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

/**
 * Provides the {@see DeliveredAtFieldInterface} methods.
 */
trait DeliveredAtFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getDeliveredAt(): ?string {
    return $this->getFieldString('field_do_n_delivered_at');
  }

  /**
   * {@inheritdoc}
   */
  public function setDeliveredAt(?string $value): static {
    $this->set('field_do_n_delivered_at', $value);

    return $this;
  }

}
