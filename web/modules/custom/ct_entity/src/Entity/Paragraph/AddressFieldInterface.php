<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_address'.
 */
interface AddressFieldInterface {

  /**
   * Gets the 'Address' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getAddress(): ?string;

  /**
   * Sets the 'Address' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setAddress(?string $value): static;

}
