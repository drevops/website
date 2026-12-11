<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\node\NodeInterface;

/**
 * Provides the reference fields of paragraphs.
 *
 * Implements ReferenceFieldInterface by reading 'field_c_p_reference'.
 */
trait ReferenceFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getReference(): ?NodeInterface {
    $entity = $this->getFieldReferencedEntity('field_c_p_reference');

    return $entity instanceof NodeInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setReference(?NodeInterface $value): static {
    $this->set('field_c_p_reference', $value);

    return $this;
  }

}
