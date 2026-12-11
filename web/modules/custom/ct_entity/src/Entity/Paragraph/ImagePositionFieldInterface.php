<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines the image position fields of paragraphs.
 *
 * @generated bundle_class_generator
 */
interface ImagePositionFieldInterface {

  /**
   * Gets the 'Image position' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getImagePosition(): ?string;

  /**
   * Sets the 'Image position' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setImagePosition(?string $value): static;

}
