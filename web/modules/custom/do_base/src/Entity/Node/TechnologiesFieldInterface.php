<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_do_n_technologies'.
 */
interface TechnologiesFieldInterface {

  /**
   * Gets the technologies.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The technologies, keyed by field delta.
   */
  public function getTechnologies(): array;

  /**
   * Sets the technologies.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The technologies.
   *
   * @return $this
   */
  public function setTechnologies(array $values): static;

}
