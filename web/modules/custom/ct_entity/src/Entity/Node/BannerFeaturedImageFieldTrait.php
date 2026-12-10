<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Provides the {@see BannerFeaturedImageFieldInterface} methods.
 */
trait BannerFeaturedImageFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerFeaturedImage(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_n_banner_featured_image');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerFeaturedImage(?MediaInterface $value): static {
    $this->set('field_c_n_banner_featured_image', $value);

    return $this;
  }

}
