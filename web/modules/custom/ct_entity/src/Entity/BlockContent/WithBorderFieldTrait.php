<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Provides the {@see WithBorderFieldInterface} methods.
 */
trait WithBorderFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getWithBorder(): bool {
    return $this->getFieldBoolean('field_c_b_with_border');
  }

  /**
   * {@inheritdoc}
   */
  public function setWithBorder(bool $value): static {
    $this->set('field_c_b_with_border', $value);

    return $this;
  }

}
