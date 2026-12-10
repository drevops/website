<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_feed_title'.
 */
interface FeedTitleFieldInterface {

  /**
   * Gets the feed title.
   *
   * @return string|null
   *   The feed title, or NULL when the field is empty.
   */
  public function getFeedTitle(): ?string;

  /**
   * Sets the feed title.
   *
   * @param string|null $value
   *   The feed title, or NULL to empty the field.
   *
   * @return $this
   */
  public function setFeedTitle(?string $value): static;

}
