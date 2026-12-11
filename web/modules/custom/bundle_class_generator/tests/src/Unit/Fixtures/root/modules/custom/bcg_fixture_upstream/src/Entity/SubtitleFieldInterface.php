<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity;

/**
 * Defines the subtitle fields of content items.
 */
interface SubtitleFieldInterface {

  /**
   * Gets the 'Subtitle' value.
   */
  public function getSubtitle(): ?string;

  /**
   * Sets the 'Subtitle' value.
   */
  public function setSubtitle(?string $value): static;

}
