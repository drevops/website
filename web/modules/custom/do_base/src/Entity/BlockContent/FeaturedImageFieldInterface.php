<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\BlockContent;

use Drupal\media\MediaInterface;

/**
 * Defines a block content with 'field_c_b_featured_image'.
 */
interface FeaturedImageFieldInterface {

  /**
   * Gets the featured image.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The featured image, or NULL when the field is empty or the entity is
   *   gone.
   */
  public function getFeaturedImage(): ?MediaInterface;

  /**
   * Sets the featured image.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The featured image, or NULL to empty the field.
   *
   * @return $this
   */
  public function setFeaturedImage(?MediaInterface $value): static;

}
