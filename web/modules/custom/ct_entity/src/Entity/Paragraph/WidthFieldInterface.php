<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_width'.
 */
interface WidthFieldInterface {

  /**
   * Gets the 'Width' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getWidth(): ?string;

  /**
   * Sets the 'Width' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setWidth(?string $value): static;

}
