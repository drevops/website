<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

/**
 * Defines the topics fields of content items and paragraphs.
 *
 * @generated bundle_class_generator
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
