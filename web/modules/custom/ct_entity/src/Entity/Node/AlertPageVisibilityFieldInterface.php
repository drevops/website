<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_alert_page_visibility'.
 */
interface AlertPageVisibilityFieldInterface {

  /**
   * Gets the 'Page visibility' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getAlertPageVisibility(): ?string;

  /**
   * Sets the 'Page visibility' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setAlertPageVisibility(?string $value): static;

}
