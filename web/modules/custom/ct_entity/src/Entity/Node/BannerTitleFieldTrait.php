<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see BannerTitleFieldInterface} methods.
 */
trait BannerTitleFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerTitle(): ?string {
    return $this->getFieldString('field_c_n_banner_title');
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerTitle(?string $value): static {
    $this->set('field_c_n_banner_title', $value);

    return $this;
  }

}
