<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the expand fields of paragraphs.
 *
 * Implements ExpandFieldInterface by reading 'field_c_p_expand'.
 */
trait ExpandFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getExpand(): bool {
    return $this->getFieldBoolean('field_c_p_expand');
  }

  /**
   * {@inheritdoc}
   */
  public function setExpand(bool $value): static {
    $this->set('field_c_p_expand', $value);

    return $this;
  }

}
