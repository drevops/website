<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see BannerTypeFieldInterface} methods.
 */
trait BannerTypeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerType(): ?string {
    return $this->getFieldString('field_c_n_banner_type');
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerType(?string $value): static {
    $this->set('field_c_n_banner_type', $value);

    return $this;
  }

}
