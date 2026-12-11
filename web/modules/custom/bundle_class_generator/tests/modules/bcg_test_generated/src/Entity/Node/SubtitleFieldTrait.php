<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the subtitle fields of content items.
 *
 * Implements SubtitleFieldInterface by reading 'field_bcg_subtitle'.
 *
 * @generated bundle_class_generator
 */
trait SubtitleFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_bcg_subtitle')]
  public function getSubtitle(): ?string {
    return $this->getFieldString('field_bcg_subtitle');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_bcg_subtitle')]
  public function setSubtitle(?string $value): static {
    $this->set('field_bcg_subtitle', $value);

    return $this;
  }

}
