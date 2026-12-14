<?php

declare(strict_types=1);

namespace Drupal\bcg_test_legacy\Entity;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\node\Entity\Node;

/**
 * A hand-written story class that reads its fields inline.
 */
#[Bundle(
  entityType: 'node',
  bundle: 'bcg_story',
)]
class Story extends Node {

  /**
   * Gets the subtitle.
   */
  public function getSubtitle(): string {
    return (string) $this->get('field_bcg_subtitle')->value;
  }

  /**
   * Checks whether the story is featured.
   */
  public function isFeatured(): bool {
    return $this->hasField('field_bcg_featured') && (bool) $this->field_bcg_featured->value;
  }

  /**
   * Gets the featured flag, reading the subtitle by mistake.
   */
  public function getFeatured(): string {
    return (string) $this->get('field_bcg_subtitle')->value;
  }

  /**
   * Gets the title followed by the subtitle.
   */
  public function getHeadline(): string {
    return $this->label() . ': ' . $this->getSubtitle();
  }

}
