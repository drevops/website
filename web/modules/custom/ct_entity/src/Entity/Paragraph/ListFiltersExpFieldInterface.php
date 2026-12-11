<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_filters_exp'.
 */
interface ListFiltersExpFieldInterface {

  /**
   * Gets the 'Exposed filters' values.
   *
   * @return string[]
   *   The values, in field order.
   */
  public function getListFiltersExp(): array;

  /**
   * Sets the 'Exposed filters' values.
   *
   * @param string[] $values
   *   The values.
   */
  public function setListFiltersExp(array $values): static;

}
