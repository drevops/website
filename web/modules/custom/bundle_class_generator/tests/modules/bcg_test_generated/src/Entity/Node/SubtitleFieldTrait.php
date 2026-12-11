<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Entity\Node;

/**
 * Provides the subtitle fields of content items.
 *
 * Implements SubtitleFieldInterface by reading 'field_bcg_subtitle'.
 */
trait SubtitleFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSubtitle(): ?string {
    return $this->getFieldString('field_bcg_subtitle');
  }

  /**
   * {@inheritdoc}
   */
  public function setSubtitle(?string $value): static {
    $this->set('field_bcg_subtitle', $value);

    return $this;
  }

}
