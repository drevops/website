<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the background fields of paragraphs.
 *
 * Implements BackgroundFieldInterface by reading 'field_c_p_background'.
 */
trait BackgroundFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBackground(): bool {
    return $this->getFieldBoolean('field_c_p_background');
  }

  /**
   * {@inheritdoc}
   */
  public function setBackground(bool $value): static {
    $this->set('field_c_p_background', $value);

    return $this;
  }

}
