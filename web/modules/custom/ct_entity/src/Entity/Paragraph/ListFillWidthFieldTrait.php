<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListFillWidthFieldInterface} methods.
 */
trait ListFillWidthFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListFillWidth(): bool {
    return $this->getFieldBoolean('field_c_p_list_fill_width');
  }

  /**
   * {@inheritdoc}
   */
  public function setListFillWidth(bool $value): static {
    $this->set('field_c_p_list_fill_width', $value);

    return $this;
  }

}
