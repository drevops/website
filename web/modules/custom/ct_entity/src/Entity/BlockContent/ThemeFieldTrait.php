<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Provides the {@see ThemeFieldInterface} methods.
 */
trait ThemeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getComponentTheme(): ?string {
    return $this->getFieldString('field_c_b_theme');
  }

  /**
   * {@inheritdoc}
   */
  public function setComponentTheme(?string $value): static {
    $this->set('field_c_b_theme', $value);

    return $this;
  }

}
