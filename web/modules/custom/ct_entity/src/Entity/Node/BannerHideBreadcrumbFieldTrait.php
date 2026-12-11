<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see BannerHideBreadcrumbFieldInterface} methods.
 */
trait BannerHideBreadcrumbFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerHideBreadcrumb(): bool {
    return $this->getFieldBoolean('field_c_n_banner_hide_breadcrumb');
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerHideBreadcrumb(bool $value): static {
    $this->set('field_c_n_banner_hide_breadcrumb', $value);

    return $this;
  }

}
