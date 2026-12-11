<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_link_text'.
 */
interface LinkTextFieldInterface {

  /**
   * Gets the 'Link text' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getLinkText(): ?string;

  /**
   * Sets the 'Link text' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setLinkText(?string $value): static;

}
