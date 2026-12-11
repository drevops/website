<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\paragraphs\ParagraphInterface;

/**
 * Provides the {@see LocationFieldInterface} methods.
 */
trait LocationFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getLocation(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_n_location'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setLocation(array $values): static {
    $this->set('field_c_n_location', array_values($values));

    return $this;
  }

}
