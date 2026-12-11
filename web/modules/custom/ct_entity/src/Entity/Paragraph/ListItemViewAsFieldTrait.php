<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListItemViewAsFieldInterface} methods.
 */
trait ListItemViewAsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListItemViewAs(): ?string {
    return $this->getFieldString('field_c_p_list_item_view_as');
  }

  /**
   * {@inheritdoc}
   */
  public function setListItemViewAs(?string $value): static {
    $this->set('field_c_p_list_item_view_as', $value);

    return $this;
  }

}
