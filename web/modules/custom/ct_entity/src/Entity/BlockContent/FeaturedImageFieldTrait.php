<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\media\MediaInterface;

/**
 * Provides the {@see FeaturedImageFieldInterface} methods.
 */
trait FeaturedImageFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getFeaturedImage(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_b_featured_image');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setFeaturedImage(?MediaInterface $value): static {
    $this->set('field_c_b_featured_image', $value);

    return $this;
  }

}
