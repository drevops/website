<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\ct_entity\Entity\LinkFieldInterface;

/**
 * Bundle class for the 'Search' block type.
 */
class Search extends AbstractBlockContent implements LinkFieldInterface {

  use LinkFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_search';

  /**
   * Checks the 'Show link in mobile menu' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getLinkInMobileMenu(): bool {
    return $this->getFieldBoolean('field_c_b_link_in_mobile_menu');
  }

  /**
   * Sets the 'Show link in mobile menu' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setLinkInMobileMenu(bool $value): static {
    $this->set('field_c_b_link_in_mobile_menu', $value);

    return $this;
  }

}
