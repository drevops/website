<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the vertical spacing fields of paragraphs.
 *
 * Implements \Drupal\ct_entity\Entity\VerticalSpacingFieldInterface by reading
 * 'field_c_p_vertical_spacing'.
 */
trait VerticalSpacingFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getVerticalSpacing(): ?string {
    return $this->getFieldString('field_c_p_vertical_spacing');
  }

  /**
   * {@inheritdoc}
   */
  public function setVerticalSpacing(?string $value): static {
    $this->set('field_c_p_vertical_spacing', $value);

    return $this;
  }

}
