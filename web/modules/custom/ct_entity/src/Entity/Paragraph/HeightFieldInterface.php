<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_height'.
 */
interface HeightFieldInterface {

  /**
   * Gets the 'Height' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getHeight(): ?string;

  /**
   * Sets the 'Height' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setHeight(?string $value): static;

}
