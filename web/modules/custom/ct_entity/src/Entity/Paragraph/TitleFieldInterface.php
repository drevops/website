<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_title'.
 */
interface TitleFieldInterface {

  /**
   * Gets the 'Title' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getTitle(): ?string;

  /**
   * Sets the 'Title' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setTitle(?string $value): static;

}
