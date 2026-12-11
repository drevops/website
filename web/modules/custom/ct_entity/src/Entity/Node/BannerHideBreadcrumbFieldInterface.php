<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_banner_hide_breadcrumb'.
 */
interface BannerHideBreadcrumbFieldInterface {

  /**
   * Checks the 'Hide breadcrumb' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getBannerHideBreadcrumb(): bool;

  /**
   * Sets the 'Hide breadcrumb' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setBannerHideBreadcrumb(bool $value): static;

}
