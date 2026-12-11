<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\paragraphs\ParagraphInterface;

/**
 * Provides the components fields of content blocks.
 *
 * Implements \Drupal\ct_entity\Entity\ComponentsFieldInterface by reading
 * 'field_c_b_components'.
 *
 * @generated bundle_class_generator
 */
trait ComponentsFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_b_components')]
  public function getComponents(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_b_components'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_b_components')]
  public function setComponents(array $values): static {
    $this->set('field_c_b_components', array_values($values));

    return $this;
  }

}
