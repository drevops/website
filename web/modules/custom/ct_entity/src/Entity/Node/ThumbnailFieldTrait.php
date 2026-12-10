<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Provides the {@see ThumbnailFieldInterface} methods.
 */
trait ThumbnailFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getThumbnail(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_n_thumbnail');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setThumbnail(?MediaInterface $value): static {
    $this->set('field_c_n_thumbnail', $value);

    return $this;
  }

}
