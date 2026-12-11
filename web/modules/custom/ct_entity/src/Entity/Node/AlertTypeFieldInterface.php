<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_alert_type'.
 */
interface AlertTypeFieldInterface {

  /**
   * Gets the 'Type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getAlertType(): ?string;

  /**
   * Sets the 'Type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setAlertType(?string $value): static;

}
