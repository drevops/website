<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_show_last_updated'.
 */
interface ShowLastUpdatedFieldInterface {

  /**
   * Checks the 'Show Last updated date' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getShowLastUpdated(): bool;

  /**
   * Sets the 'Show Last updated date' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setShowLastUpdated(bool $value): static;

}
