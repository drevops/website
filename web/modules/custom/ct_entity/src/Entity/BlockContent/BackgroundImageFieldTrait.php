<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\media\MediaInterface;

/**
 * Provides the {@see BackgroundImageFieldInterface} methods.
 */
trait BackgroundImageFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBackgroundImage(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_b_background_image');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setBackgroundImage(?MediaInterface $value): static {
    $this->set('field_c_b_background_image', $value);

    return $this;
  }

}
