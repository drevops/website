<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_do_n_delivered_at'.
 */
interface DeliveredAtFieldInterface {

  /**
   * Gets the delivery period.
   *
   * @return string|null
   *   The delivery period, or NULL when the field is empty.
   */
  public function getDeliveredAt(): ?string;

  /**
   * Sets the delivery period.
   *
   * @param string|null $value
   *   The delivery period, or NULL to empty the field.
   *
   * @return $this
   */
  public function setDeliveredAt(?string $value): static;

}
