<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Provides the {@see BannerBlendModeFieldInterface} methods.
 */
trait BannerBlendModeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerBlendMode(): ?string {
    return $this->getFieldString('field_c_b_banner_blend_mode');
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerBlendMode(?string $value): static {
    $this->set('field_c_b_banner_blend_mode', $value);

    return $this;
  }

}
