<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\media\MediaInterface;

/**
 * Defines a paragraph with 'field_c_p_image'.
 */
interface ImageFieldInterface {

  /**
   * Gets the first image.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The image, or NULL when the field is empty or the media is gone.
   */
  public function getImage(): ?MediaInterface;

  /**
   * Gets every image.
   *
   * @return \Drupal\media\MediaInterface[]
   *   The images, keyed by field delta.
   */
  public function getImages(): array;

  /**
   * Sets the images.
   *
   * @param \Drupal\media\MediaInterface[] $values
   *   The images.
   *
   * @return $this
   */
  public function setImages(array $values): static;

}
