<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_topics'.
 */
interface ListTopicsFieldInterface {

  /**
   * Gets the entities 'Topics' references.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The entities, keyed by field delta.
   */
  public function getListTopics(): array;

  /**
   * Gets the IDs of the entities 'Topics' references.
   *
   * @return int[]
   *   The target IDs, in field order, without loading the entities.
   */
  public function getListTopicIds(): array;

  /**
   * Sets the entities 'Topics' references.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The entities.
   */
  public function setListTopics(array $values): static;

}
