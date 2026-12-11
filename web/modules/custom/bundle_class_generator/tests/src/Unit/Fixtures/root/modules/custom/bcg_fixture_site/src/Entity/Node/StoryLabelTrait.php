<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_site\Entity\Node;

/**
 * Builds the label of a story from its subtitle and its label field.
 */
trait StoryLabelTrait {

  /**
   * Gets the label of the story.
   */
  public function getStoryLabel(): string {
    $label = $this->get('field_fxs_label') ?? $this->get('title');

    return trim($label . ' ' . $this->getSubtitle());
  }

}
