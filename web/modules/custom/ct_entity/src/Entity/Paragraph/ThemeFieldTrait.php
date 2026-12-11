<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the component theme fields of paragraphs.
 *
 * Implements \Drupal\ct_entity\Entity\ThemeFieldInterface by reading
 * 'field_c_p_theme'.
 *
 * @generated bundle_class_generator
 */
trait ThemeFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_theme')]
  public function getComponentTheme(): ?string {
    return $this->getFieldString('field_c_p_theme');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_theme')]
  public function setComponentTheme(?string $value): static {
    $this->set('field_c_p_theme', $value);

    return $this;
  }

}
