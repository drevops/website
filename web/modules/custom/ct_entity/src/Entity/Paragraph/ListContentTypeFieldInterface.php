<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_content_type'.
 */
interface ListContentTypeFieldInterface {

  /**
   * Gets the 'Content type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getListContentType(): ?string;

  /**
   * Sets the 'Content type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListContentType(?string $value): static;

}
