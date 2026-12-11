<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the component theme fields of paragraphs.
 *
 * Implements \Drupal\ct_entity\Entity\ThemeFieldInterface by reading
 * 'field_c_p_theme'.
 */
trait ThemeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getComponentTheme(): ?string {
    return $this->getFieldString('field_c_p_theme');
  }

  /**
   * {@inheritdoc}
   */
  public function setComponentTheme(?string $value): static {
    $this->set('field_c_p_theme', $value);

    return $this;
  }

}
