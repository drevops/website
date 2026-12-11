<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the component theme fields of content blocks.
 *
 * Implements \Drupal\ct_entity\Entity\ThemeFieldInterface by reading
 * 'field_c_b_theme'.
 *
 * @generated bundle_class_generator
 */
trait ThemeFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_b_theme')]
  public function getComponentTheme(): ?string {
    return $this->getFieldString('field_c_b_theme');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_b_theme')]
  public function setComponentTheme(?string $value): static {
    $this->set('field_c_b_theme', $value);

    return $this;
  }

}
