<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_location'.
 */
interface LocationFieldInterface {

  /**
   * Gets the entities 'Locations' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getLocation(): array;

  /**
   * Sets the entities 'Locations' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setLocation(array $values): static;

}
