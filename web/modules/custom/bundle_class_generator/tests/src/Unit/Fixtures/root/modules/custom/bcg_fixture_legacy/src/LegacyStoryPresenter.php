<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_legacy;

use Drupal\bcg_fixture_legacy\Entity\Node\LegacyStory;

/**
 * Builds the render values of a legacy story.
 */
class LegacyStoryPresenter {

  /**
   * Builds the values.
   *
   * @return array<string, mixed>
   *   The values.
   */
  public function present(LegacyStory $story): array {
    return [
      'subtitle' => $story->getSubtitle(),
      'summary' => $story->getSummaryLine(),
      'featured' => $story->hasFeatured(),
    ];
  }

}
