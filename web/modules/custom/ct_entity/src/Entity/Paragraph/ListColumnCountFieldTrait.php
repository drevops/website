<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListColumnCountFieldInterface} methods.
 */
trait ListColumnCountFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListColumnCount(): ?int {
    return $this->getFieldInteger('field_c_p_list_column_count');
  }

  /**
   * {@inheritdoc}
   */
  public function setListColumnCount(?int $value): static {
    $this->set('field_c_p_list_column_count', $value);

    return $this;
  }

}
