<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\BlockContent;

use Drupal\media\MediaInterface;

/**
 * Defines a block content with 'field_c_b_background_image'.
 */
interface BackgroundImageFieldInterface {

  /**
   * Gets the background image.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The background image, or NULL when the field is empty or the entity is
   *   gone.
   */
  public function getBackgroundImage(): ?MediaInterface;

  /**
   * Sets the background image.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The background image, or NULL to empty the field.
   *
   * @return $this
   */
  public function setBackgroundImage(?MediaInterface $value): static;

}
