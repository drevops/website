<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Defines a node with 'field_c_n_banner_featured_image'.
 */
interface BannerFeaturedImageFieldInterface {

  /**
   * Gets the entity 'Banner featured image' references.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getBannerFeaturedImage(): ?MediaInterface;

  /**
   * Sets the entity 'Banner featured image' references.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setBannerFeaturedImage(?MediaInterface $value): static;

}
