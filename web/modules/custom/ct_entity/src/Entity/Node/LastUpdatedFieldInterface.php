<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Defines the last updated fields of content items.
 *
 * @generated bundle_class_generator
 */
interface LastUpdatedFieldInterface {

  /**
   * Checks the 'Show Last updated date' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getShowLastUpdated(): bool;

  /**
   * Sets the 'Show Last updated date' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setShowLastUpdated(bool $value): static;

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
