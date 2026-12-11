<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\media\MediaInterface;

/**
 * Defines a content block with 'field_c_b_featured_image'.
 */
interface FeaturedImageFieldInterface {

  /**
   * Gets the entity 'Featured image' references.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getFeaturedImage(): ?MediaInterface;

  /**
   * Sets the entity 'Featured image' references.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setFeaturedImage(?MediaInterface $value): static;

}
