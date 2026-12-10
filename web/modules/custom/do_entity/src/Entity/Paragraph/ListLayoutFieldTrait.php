<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Provides the {@see ListLayoutFieldInterface} methods.
 */
trait ListLayoutFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListLayout(): ?string {
    return $this->getFieldString('field_p_list_layout');
  }

  /**
   * {@inheritdoc}
   */
  public function setListLayout(?string $value): static {
    $this->set('field_p_list_layout', $value);

    return $this;
  }

}
