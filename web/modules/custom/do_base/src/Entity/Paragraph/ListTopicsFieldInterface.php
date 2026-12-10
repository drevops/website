<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_topics'.
 */
interface ListTopicsFieldInterface {

  /**
   * Gets the listed topics.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The listed topics, keyed by field delta.
   */
  public function getListTopics(): array;

  /**
   * Gets the IDs of the listed topics without loading them.
   *
   * @return int[]
   *   The target IDs, in field order.
   */
  public function getListTopicIds(): array;

  /**
   * Sets the listed topics.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The listed topics.
   *
   * @return $this
   */
  public function setListTopics(array $values): static;

}
