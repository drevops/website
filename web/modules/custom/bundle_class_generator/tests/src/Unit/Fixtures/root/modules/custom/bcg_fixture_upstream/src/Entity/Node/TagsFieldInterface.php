<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

/**
 * Defines the tagging fields of content items.
 */
interface TagsFieldInterface {

  /**
   * Gets the tags.
   *
   * @return list<string>
   *   The tags.
   */
  public function getTags(): array;

  /**
   * Gets the IDs of the tags.
   *
   * @return list<string>
   *   The tag IDs.
   */
  public function getTagIds(): array;

  /**
   * Sets the tags.
   *
   * @param list<string> $values
   *   The tags.
   */
  public function setTags(array $values): static;

}
