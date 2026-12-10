<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_c_n_topics'.
 */
interface TopicsFieldInterface {

  /**
   * Gets the topics.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The topics, keyed by field delta.
   */
  public function getTopics(): array;

  /**
   * Sets the topics.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The topics.
   *
   * @return $this
   */
  public function setTopics(array $values): static;

}
