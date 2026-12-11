<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Defines a node with 'field_c_n_custom_last_updated'.
 */
interface CustomLastUpdatedFieldInterface {

  /**
   * Gets the 'Custom Last updated date' date.
   *
   * @return \Drupal\Core\Datetime\DrupalDateTime|null
   *   The date, or NULL when the field is empty.
   */
  public function getCustomLastUpdated(): ?DrupalDateTime;

  /**
   * Sets the 'Custom Last updated date' date.
   *
   * @param string|null $value
   *   The date in the storage format of the field, or NULL to empty the field.
   */
  public function setCustomLastUpdated(?string $value): static;

}
