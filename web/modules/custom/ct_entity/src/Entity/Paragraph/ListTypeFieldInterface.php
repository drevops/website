<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_type'.
 */
interface ListTypeFieldInterface {

  /**
   * Gets the 'List type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getListType(): ?string;

  /**
   * Sets the 'List type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListType(?string $value): static;

}
