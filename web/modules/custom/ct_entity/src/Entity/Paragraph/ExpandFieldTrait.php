<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the expand fields of paragraphs.
 *
 * Implements ExpandFieldInterface by reading 'field_c_p_expand'.
 *
 * @generated bundle_class_generator
 */
trait ExpandFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_expand')]
  public function getExpand(): bool {
    return $this->getFieldBoolean('field_c_p_expand');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_expand')]
  public function setExpand(bool $value): static {
    $this->set('field_c_p_expand', $value);

    return $this;
  }

}
