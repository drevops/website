<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\media\MediaInterface;

/**
 * Provides the {@see DocumentFieldInterface} methods.
 */
trait DocumentFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getDocument(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_document'), static fn(mixed $entity): bool => $entity instanceof MediaInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setDocument(array $values): static {
    $this->set('field_c_p_document', array_values($values));

    return $this;
  }

}
