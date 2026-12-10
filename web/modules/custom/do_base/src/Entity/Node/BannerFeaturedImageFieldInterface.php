<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Defines a node with 'field_c_n_banner_featured_image'.
 */
interface BannerFeaturedImageFieldInterface {

  /**
   * Gets the banner featured image.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The banner featured image, or NULL when the field is empty or the entity
   *   is gone.
   */
  public function getBannerFeaturedImage(): ?MediaInterface;

  /**
   * Sets the banner featured image.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The banner featured image, or NULL to empty the field.
   *
   * @return $this
   */
  public function setBannerFeaturedImage(?MediaInterface $value): static;

}
