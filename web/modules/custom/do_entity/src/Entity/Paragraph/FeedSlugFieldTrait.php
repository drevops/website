<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Provides the {@see FeedSlugFieldInterface} methods.
 */
trait FeedSlugFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getFeedSlug(): ?string {
    return $this->getFieldString('field_c_p_list_feed_slug');
  }

  /**
   * {@inheritdoc}
   */
  public function setFeedSlug(?string $value): static {
    $this->set('field_c_p_list_feed_slug', $value);

    return $this;
  }

}
