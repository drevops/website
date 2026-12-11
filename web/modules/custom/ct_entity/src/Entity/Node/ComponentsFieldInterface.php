<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_components'.
 */
interface ComponentsFieldInterface {

  /**
   * Gets the entities 'Components' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getComponents(): array;

  /**
   * Sets the entities 'Components' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setComponents(array $values): static;

}
