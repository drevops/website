<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_limit'.
 */
interface ListLimitFieldInterface {

  /**
   * Gets the 'Limit' value.
   *
   * @return int|null
   *   The value, or NULL when the field is empty.
   */
  public function getListLimit(): ?int;

  /**
   * Sets the 'Limit' value.
   *
   * @param int|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListLimit(?int $value): static;

}
