<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the vertical spacing fields of paragraphs.
 *
 * Implements \Drupal\ct_entity\Entity\VerticalSpacingFieldInterface by reading
 * 'field_c_p_vertical_spacing'.
 *
 * @generated bundle_class_generator
 */
trait VerticalSpacingFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_vertical_spacing')]
  public function getVerticalSpacing(): ?string {
    return $this->getFieldString('field_c_p_vertical_spacing');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_vertical_spacing')]
  public function setVerticalSpacing(?string $value): static {
    $this->set('field_c_p_vertical_spacing', $value);

    return $this;
  }

}
