<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\taxonomy\TermInterface;

/**
 * Defines a node with 'field_do_n_sector'.
 */
interface SectorFieldInterface {

  /**
   * Gets the sector.
   *
   * @return \Drupal\taxonomy\TermInterface|null
   *   The sector, or NULL when the field is empty or the entity is gone.
   */
  public function getSector(): ?TermInterface;

  /**
   * Sets the sector.
   *
   * @param \Drupal\taxonomy\TermInterface|null $value
   *   The sector, or NULL to empty the field.
   *
   * @return $this
   */
  public function setSector(?TermInterface $value): static;

}
