<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListLimitFieldInterface} methods.
 */
trait ListLimitFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListLimit(): ?int {
    return $this->getFieldInteger('field_c_p_list_limit');
  }

  /**
   * {@inheritdoc}
   */
  public function setListLimit(?int $value): static {
    $this->set('field_c_p_list_limit', $value);

    return $this;
  }

}
