<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_location'.
 */
interface LocationFieldInterface {

  /**
   * Gets the 'Location' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getLocation(): ?string;

  /**
   * Sets the 'Location' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setLocation(?string $value): static;

}
