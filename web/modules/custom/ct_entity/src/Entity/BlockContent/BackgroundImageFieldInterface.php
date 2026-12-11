<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\media\MediaInterface;

/**
 * Defines a content block with 'field_c_b_background_image'.
 */
interface BackgroundImageFieldInterface {

  /**
   * Gets the entity 'Background image' references.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getBackgroundImage(): ?MediaInterface;

  /**
   * Sets the entity 'Background image' references.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setBackgroundImage(?MediaInterface $value): static;

}
