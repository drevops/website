<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_ids\Entity\Node;

/**
 * Defines the related fields of content items.
 */
interface RelatedFieldInterface {

  /**
   * Gets the related entities.
   */
  public function getRelated(): array;

  /**
   * Gets the keys of the related entities.
   */
  public function getRelatedKeys(): array;

  /**
   * Sets the related entities.
   */
  public function setRelated(array $values): static;

}
