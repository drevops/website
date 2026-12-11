<?php

declare(strict_types=1);

namespace Drupal\bcg_test_legacy\Entity;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\node\Entity\Node;
use Drupal\user\UserInterface;

/**
 * A hand-written event class that reads its fields inline.
 */
#[Bundle(
  entityType: 'node',
  bundle: 'bcg_event',
)]
class Event extends Node {

  /**
   * Gets the subtitle.
   */
  public function getSubtitle(): string {
    return (string) $this->get('field_bcg_subtitle')->value;
  }

  /**
   * Gets the organiser.
   */
  public function getOrganiser(): ?UserInterface {
    $user = $this->get('field_bcg_organiser')->entity;

    return $user instanceof UserInterface ? $user : NULL;
  }

}
