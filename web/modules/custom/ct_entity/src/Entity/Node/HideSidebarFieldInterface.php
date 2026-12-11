<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_hide_sidebar'.
 */
interface HideSidebarFieldInterface {

  /**
   * Checks the 'Hide sidebar' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getHideSidebar(): bool;

  /**
   * Sets the 'Hide sidebar' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setHideSidebar(bool $value): static;

}
