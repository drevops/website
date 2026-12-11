<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_site\Entity\Node;

use Drupal\bcg_fixture_upstream\Entity\Node\Story as UpstreamStory;
use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Bundle class for the 'Story' content type.
 *
 * @generated bundle_class_generator
 */
class Story extends UpstreamStory {

  use StoryLabelTrait;

  /**
   * Gets the 'Reading time' value.
   */
  #[ReadsField('field_fxs_reading_time')]
  public function getReadingTime(): ?int {
    $value = $this->get('field_fxs_reading_time');

    return is_int($value) ? $value : NULL;
  }

  /**
   * Sets the 'Reading time' value.
   */
  #[ReadsField(fieldName: 'field_fxs_reading_time')]
  public function setReadingTime(?int $value): static {
    $this->set('field_fxs_reading_time', $value);

    return $this;
  }

}
