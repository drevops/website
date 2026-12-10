<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\taxonomy\TermInterface;

/**
 * Provides the {@see ListTopicsFieldInterface} methods.
 */
trait ListTopicsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListTopics(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_list_topics'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function getListTopicIds(): array {
    return $this->getFieldTargetIds('field_c_p_list_topics');
  }

  /**
   * {@inheritdoc}
   */
  public function setListTopics(array $values): static {
    $this->set('field_c_p_list_topics', array_values($values));

    return $this;
  }

}
