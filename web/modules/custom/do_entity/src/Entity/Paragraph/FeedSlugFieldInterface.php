<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_feed_slug'.
 */
interface FeedSlugFieldInterface {

  /**
   * Gets the feed slug.
   *
   * @return string|null
   *   The feed slug, or NULL when the field is empty.
   */
  public function getFeedSlug(): ?string;

  /**
   * Sets the feed slug.
   *
   * @param string|null $value
   *   The feed slug, or NULL to empty the field.
   */
  public function setFeedSlug(?string $value): static;

}
