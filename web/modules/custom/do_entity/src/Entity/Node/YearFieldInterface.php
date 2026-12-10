<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

/**
 * Defines a node with 'field_do_n_year'.
 */
interface YearFieldInterface {

  /**
   * Gets the year.
   *
   * @return int|null
   *   The year, or NULL when the field is empty.
   */
  public function getYear(): ?int;

  /**
   * Sets the year.
   *
   * @param int|null $value
   *   The year, or NULL to empty the field.
   */
  public function setYear(?int $value): static;

}
