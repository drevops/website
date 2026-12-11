<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_column_count'.
 */
interface ListColumnCountFieldInterface {

  /**
   * Gets the 'Column count' value.
   *
   * @return int|null
   *   The value, or NULL when the field is empty.
   */
  public function getListColumnCount(): ?int;

  /**
   * Sets the 'Column count' value.
   *
   * @param int|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListColumnCount(?int $value): static;

}
