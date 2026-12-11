<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the vertical spacing fields of content items.
 *
 * Implements \Drupal\ct_entity\Entity\VerticalSpacingFieldInterface by reading
 * 'field_c_n_vertical_spacing'.
 */
trait VerticalSpacingFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getVerticalSpacing(): ?string {
    return $this->getFieldString('field_c_n_vertical_spacing');
  }

  /**
   * {@inheritdoc}
   */
  public function setVerticalSpacing(?string $value): static {
    $this->set('field_c_n_vertical_spacing', $value);

    return $this;
  }

}
