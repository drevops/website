<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_legacy\Entity\Node;

/**
 * Formats text for legacy bundle classes.
 */
trait LegacyFormatTrait {

  /**
   * Gets the teaser.
   */
  public function getTeaser(): string {
    return $this->trimText((string) $this->get('field_fx_teaser'));
  }

  /**
   * Trims text to 1 line.
   */
  protected function trimText(string $text): string {
    return trim(strtok($text, "\n") ?: '');
  }

}
