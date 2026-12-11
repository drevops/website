<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the background fields of paragraphs.
 *
 * Implements BackgroundFieldInterface by reading 'field_c_p_background'.
 *
 * @generated bundle_class_generator
 */
trait BackgroundFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_background')]
  public function getBackground(): bool {
    return $this->getFieldBoolean('field_c_p_background');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_background')]
  public function setBackground(bool $value): static {
    $this->set('field_c_p_background', $value);

    return $this;
  }

}
