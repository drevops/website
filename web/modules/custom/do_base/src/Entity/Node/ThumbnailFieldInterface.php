<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Defines a node with 'field_c_n_thumbnail'.
 */
interface ThumbnailFieldInterface {

  /**
   * Gets the thumbnail.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The thumbnail, or NULL when the field is empty or the entity is gone.
   */
  public function getThumbnail(): ?MediaInterface;

  /**
   * Sets the thumbnail.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The thumbnail, or NULL to empty the field.
   *
   * @return $this
   */
  public function setThumbnail(?MediaInterface $value): static;

}
