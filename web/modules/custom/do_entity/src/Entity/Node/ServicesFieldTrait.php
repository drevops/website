<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

use Drupal\node\NodeInterface as UpstreamNodeInterface;

/**
 * Provides the {@see ServicesFieldInterface} methods.
 */
trait ServicesFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getServices(): array {
    return array_filter($this->getFieldReferencedEntities('field_do_n_services'), static fn(mixed $entity): bool => $entity instanceof UpstreamNodeInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setServices(array $values): static {
    $this->set('field_do_n_services', array_values($values));

    return $this;
  }

}
