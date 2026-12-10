<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

use Drupal\taxonomy\TermInterface;

/**
 * Provides the {@see TechnologiesFieldInterface} methods.
 */
trait TechnologiesFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTechnologies(): array {
    return array_filter($this->getFieldReferencedEntities('field_do_n_technologies'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setTechnologies(array $values): static {
    $this->set('field_do_n_technologies', array_values($values));

    return $this;
  }

}
