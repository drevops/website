<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

/**
 * Implements the subtitle fields of content items.
 */
trait SubtitleFieldTrait {

  /**
   * Gets the 'Subtitle' value.
   */
  public function getSubtitle(): ?string {
    $value = $this->get('field_fx_subtitle');

    return is_string($value) ? $value : NULL;
  }

  /**
   * Sets the 'Subtitle' value.
   */
  public function setSubtitle(?string $value): static {
    $this->set('field_fx_subtitle', $value);

    return $this;
  }

}
