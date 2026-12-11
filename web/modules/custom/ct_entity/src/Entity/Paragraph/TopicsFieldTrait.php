<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\taxonomy\TermInterface;

/**
 * Provides the topics fields of paragraphs.
 *
 * Implements \Drupal\ct_entity\Entity\TopicsFieldInterface by reading
 * 'field_c_p_topics'.
 */
trait TopicsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTopics(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_topics'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setTopics(array $values): static {
    $this->set('field_c_p_topics', array_values($values));

    return $this;
  }

}
