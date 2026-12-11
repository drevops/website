<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_limit_type'.
 */
interface ListLimitTypeFieldInterface {

  /**
   * Gets the 'Limit type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getListLimitType(): ?string;

  /**
   * Sets the 'Limit type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListLimitType(?string $value): static;

}
