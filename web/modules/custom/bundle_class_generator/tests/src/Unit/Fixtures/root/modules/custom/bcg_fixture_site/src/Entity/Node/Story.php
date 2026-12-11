<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_site\Entity\Node;

use Drupal\bcg_fixture_upstream\Entity\Node\Story as UpstreamStory;

/**
 * Bundle class for the 'Story' content type.
 */
class Story extends UpstreamStory {

  use StoryLabelTrait;

  /**
   * Gets the 'Reading time' value.
   */
  public function getReadingTime(): ?int {
    $value = $this->get('field_fxs_reading_time');

    return is_int($value) ? $value : NULL;
  }

  /**
   * Sets the 'Reading time' value.
   */
  public function setReadingTime(?int $value): static {
    $this->set('field_fxs_reading_time', $value);

    return $this;
  }

}
