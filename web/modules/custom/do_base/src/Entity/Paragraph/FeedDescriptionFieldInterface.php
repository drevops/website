<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_feed_description'.
 */
interface FeedDescriptionFieldInterface {

  /**
   * Gets the feed description.
   *
   * @return string|null
   *   The feed description, or NULL when the field is empty.
   */
  public function getFeedDescription(): ?string;

  /**
   * Sets the feed description.
   *
   * @param string|null $value
   *   The feed description, or NULL to empty the field.
   *
   * @return $this
   */
  public function setFeedDescription(?string $value): static;

}
