<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Provides the {@see LinkInMobileMenuFieldInterface} methods.
 */
trait LinkInMobileMenuFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getLinkInMobileMenu(): bool {
    return $this->getFieldBoolean('field_c_b_link_in_mobile_menu');
  }

  /**
   * {@inheritdoc}
   */
  public function setLinkInMobileMenu(bool $value): static {
    $this->set('field_c_b_link_in_mobile_menu', $value);

    return $this;
  }

}
