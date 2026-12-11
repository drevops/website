<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_show_toc'.
 */
interface ShowTocFieldInterface {

  /**
   * Checks the 'Show Table of Contents' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getShowToc(): bool;

  /**
   * Sets the 'Show Table of Contents' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setShowToc(bool $value): static;

}
