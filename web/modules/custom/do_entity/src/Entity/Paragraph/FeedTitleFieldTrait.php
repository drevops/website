<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Provides the {@see FeedTitleFieldInterface} methods.
 */
trait FeedTitleFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getFeedTitle(): ?string {
    return $this->getFieldString('field_c_p_list_feed_title');
  }

  /**
   * {@inheritdoc}
   */
  public function setFeedTitle(?string $value): static {
    $this->set('field_c_p_list_feed_title', $value);

    return $this;
  }

}
