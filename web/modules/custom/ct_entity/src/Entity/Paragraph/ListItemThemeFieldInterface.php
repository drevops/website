<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_item_theme'.
 */
interface ListItemThemeFieldInterface {

  /**
   * Gets the 'Item theme' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getListItemTheme(): ?string;

  /**
   * Sets the 'Item theme' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListItemTheme(?string $value): static;

}
