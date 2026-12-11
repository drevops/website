<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListItemThemeFieldInterface} methods.
 */
trait ListItemThemeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListItemTheme(): ?string {
    return $this->getFieldString('field_c_p_list_item_theme');
  }

  /**
   * {@inheritdoc}
   */
  public function setListItemTheme(?string $value): static {
    $this->set('field_c_p_list_item_theme', $value);

    return $this;
  }

}
