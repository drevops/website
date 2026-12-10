<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Provides the {@see FeedDescriptionFieldInterface} methods.
 */
trait FeedDescriptionFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getFeedDescription(): ?string {
    return $this->getFieldString('field_c_p_list_feed_description');
  }

  /**
   * {@inheritdoc}
   */
  public function setFeedDescription(?string $value): static {
    $this->set('field_c_p_list_feed_description', $value);

    return $this;
  }

}
