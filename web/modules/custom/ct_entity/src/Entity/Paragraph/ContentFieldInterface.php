<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines the content fields of paragraphs.
 *
 * @generated bundle_class_generator
 */
interface ContentFieldInterface {

  /**
   * Gets the 'Content' markup.
   *
   * @return string|null
   *   The unfiltered markup, or NULL when the field is empty.
   */
  public function getContent(): ?string;

  /**
   * Sets the 'Content' markup.
   *
   * @param string|null $value
   *   The markup, or NULL to empty the field.
   * @param string|null $format
   *   The text format ID, or NULL for the fallback format.
   */
  public function setContent(?string $value, ?string $format = NULL): static;

}
