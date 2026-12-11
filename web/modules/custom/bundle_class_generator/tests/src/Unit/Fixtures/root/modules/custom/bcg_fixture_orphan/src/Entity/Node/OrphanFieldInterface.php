<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_orphan\Entity\Node;

/**
 * Defines the orphan fields of content items.
 */
interface OrphanFieldInterface {

  /**
   * Gets the orphan value.
   */
  public function getOrphan(): ?string;

}
