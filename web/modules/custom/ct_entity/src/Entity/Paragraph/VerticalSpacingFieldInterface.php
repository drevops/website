<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_vertical_spacing'.
 */
interface VerticalSpacingFieldInterface {

  /**
   * Gets the 'Vertical spacing' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getVerticalSpacing(): ?string;

  /**
   * Sets the 'Vertical spacing' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setVerticalSpacing(?string $value): static;

}
