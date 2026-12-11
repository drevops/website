<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_item_view_as'.
 */
interface ListItemViewAsFieldInterface {

  /**
   * Gets the 'Display items as' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getListItemViewAs(): ?string;

  /**
   * Sets the 'Display items as' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListItemViewAs(?string $value): static;

}
