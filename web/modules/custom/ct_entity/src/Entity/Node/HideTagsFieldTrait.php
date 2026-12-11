<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the hide tags fields of content items.
 *
 * Implements HideTagsFieldInterface by reading 'field_c_n_hide_tags'.
 *
 * @generated bundle_class_generator
 */
trait HideTagsFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_hide_tags')]
  public function getHideTags(): bool {
    return $this->getFieldBoolean('field_c_n_hide_tags');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_hide_tags')]
  public function setHideTags(bool $value): static {
    $this->set('field_c_n_hide_tags', $value);

    return $this;
  }

}
