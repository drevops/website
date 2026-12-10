<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_content_type'.
 */
interface ListContentTypeFieldInterface {

  /**
   * Gets the listed content type.
   *
   * @return string|null
   *   The listed content type, or NULL when the field is empty.
   */
  public function getListContentType(): ?string;

  /**
   * Sets the listed content type.
   *
   * @param string|null $value
   *   The listed content type, or NULL to empty the field.
   *
   * @return $this
   */
  public function setListContentType(?string $value): static;

}
