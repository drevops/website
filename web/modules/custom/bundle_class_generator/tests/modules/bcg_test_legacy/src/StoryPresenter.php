<?php

declare(strict_types=1);

namespace Drupal\bcg_test_legacy;

use Drupal\bcg_test_legacy\Entity\Story;

/**
 * Calls the legacy story class, as feature code does.
 */
final class StoryPresenter {

  /**
   * Builds the heading of a story.
   */
  public function heading(Story $story): string {
    return $story->getHeadline();
  }

}
