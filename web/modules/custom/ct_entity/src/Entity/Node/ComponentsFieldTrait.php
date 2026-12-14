<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\paragraphs\ParagraphInterface;

/**
 * Provides the components fields of content items.
 *
 * Implements \Drupal\ct_entity\Entity\ComponentsFieldInterface by reading
 * 'field_c_n_components'.
 */
trait ComponentsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getComponents(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_n_components'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setComponents(array $values): static {
    $this->set('field_c_n_components', array_values($values));

    return $this;
  }

}
