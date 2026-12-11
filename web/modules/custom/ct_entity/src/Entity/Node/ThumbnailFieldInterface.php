<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Defines the thumbnail fields of content items.
 *
 * @generated bundle_class_generator
 */
interface ThumbnailFieldInterface {

  /**
   * Gets the entity 'Thumbnail' references.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getThumbnail(): ?MediaInterface;

  /**
   * Sets the entity 'Thumbnail' references.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setThumbnail(?MediaInterface $value): static;

}
