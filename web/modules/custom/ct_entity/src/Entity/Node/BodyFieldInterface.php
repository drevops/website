<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines the body fields of content items.
 *
 * @generated bundle_class_generator
 */
interface BodyFieldInterface {

  /**
   * Gets the 'Message' markup.
   *
   * @return string|null
   *   The unfiltered markup, or NULL when the field is empty.
   */
  public function getBody(): ?string;

  /**
   * Sets the 'Message' markup.
   *
   * @param string|null $value
   *   The markup, or NULL to empty the field.
   * @param string|null $format
   *   The text format ID, or NULL for the fallback format.
   */
  public function setBody(?string $value, ?string $format = NULL): static;

}
