<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_ids\Entity\Node;

/**
 * Describes how a node presents itself, written by hand without a trait.
 */
interface PresentationFieldInterface {

  /**
   * Gets the presentation style.
   */
  public function getPresentation(): string;

}
