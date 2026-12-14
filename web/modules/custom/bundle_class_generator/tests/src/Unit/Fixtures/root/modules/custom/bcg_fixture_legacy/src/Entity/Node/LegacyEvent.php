<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_legacy\Entity\Node;

use BcgCore\CoreEntity;

/**
 * Hand-written bundle class for the 'Event' content type.
 */
class LegacyEvent extends CoreEntity {

  /**
   * Gets the venue.
   */
  public function getVenue(): ?string {
    $value = $this->get('field_fx_venue');

    return is_string($value) ? $value : NULL;
  }

}
