<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListTypeFieldInterface} methods.
 */
trait ListTypeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListType(): ?string {
    return $this->getFieldString('field_c_p_list_type');
  }

  /**
   * {@inheritdoc}
   */
  public function setListType(?string $value): static {
    $this->set('field_c_p_list_type', $value);

    return $this;
  }

}
