<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_topics'.
 */
interface TopicsFieldInterface {

  /**
   * Gets the entities 'Topics' references.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The entities, keyed by field delta.
   */
  public function getTopics(): array;

  /**
   * Sets the entities 'Topics' references.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The entities.
   */
  public function setTopics(array $values): static;

}
