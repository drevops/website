<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\node\NodeInterface;

/**
 * Provides the reference fields of paragraphs.
 *
 * Implements ReferenceFieldInterface by reading 'field_c_p_reference'.
 *
 * @generated bundle_class_generator
 */
trait ReferenceFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_reference')]
  public function getReference(): ?NodeInterface {
    $entity = $this->getFieldReferencedEntity('field_c_p_reference');

    return $entity instanceof NodeInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_reference')]
  public function setReference(?NodeInterface $value): static {
    $this->set('field_c_p_reference', $value);

    return $this;
  }

}
