<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_p_list_layout'.
 */
interface ListLayoutFieldInterface {

  /**
   * Gets the list layout.
   *
   * @return string|null
   *   The list layout, or NULL when the field is empty.
   */
  public function getListLayout(): ?string;

  /**
   * Sets the list layout.
   *
   * @param string|null $value
   *   The list layout, or NULL to empty the field.
   *
   * @return $this
   */
  public function setListLayout(?string $value): static;

}
