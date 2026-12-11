<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see BannerThemeFieldInterface} methods.
 */
trait BannerThemeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerTheme(): ?string {
    return $this->getFieldString('field_c_n_banner_theme');
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerTheme(?string $value): static {
    $this->set('field_c_n_banner_theme', $value);

    return $this;
  }

}
