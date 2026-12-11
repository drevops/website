<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Implements the subtitle fields of content items.
 *
 * @generated bundle_class_generator
 */
trait SubtitleFieldTrait {

  /**
   * Gets the 'Subtitle' value.
   */
  #[ReadsField('field_fx_subtitle')]
  public function getSubtitle(): ?string {
    $value = $this->get('field_fx_subtitle');

    return is_string($value) ? $value : NULL;
  }

  /**
   * Sets the 'Subtitle' value.
   */
  #[ReadsField('field_fx_subtitle')]
  public function setSubtitle(?string $value): static {
    $this->set('field_fx_subtitle', $value);

    return $this;
  }

}
