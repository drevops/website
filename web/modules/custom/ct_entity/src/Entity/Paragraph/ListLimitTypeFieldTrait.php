<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListLimitTypeFieldInterface} methods.
 */
trait ListLimitTypeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListLimitType(): ?string {
    return $this->getFieldString('field_c_p_list_limit_type');
  }

  /**
   * {@inheritdoc}
   */
  public function setListLimitType(?string $value): static {
    $this->set('field_c_p_list_limit_type', $value);

    return $this;
  }

}
