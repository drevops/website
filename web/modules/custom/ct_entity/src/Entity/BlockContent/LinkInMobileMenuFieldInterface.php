<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Defines a content block with 'field_c_b_link_in_mobile_menu'.
 */
interface LinkInMobileMenuFieldInterface {

  /**
   * Checks the 'Show link in mobile menu' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getLinkInMobileMenu(): bool;

  /**
   * Sets the 'Show link in mobile menu' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setLinkInMobileMenu(bool $value): static;

}
