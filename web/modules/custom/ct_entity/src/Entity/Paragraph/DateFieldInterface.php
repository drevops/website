<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Defines the date fields of paragraphs.
 *
 * @generated bundle_class_generator
 */
interface DateFieldInterface {

  /**
   * Gets the 'Date' date.
   *
   * @return \Drupal\Core\Datetime\DrupalDateTime|null
   *   The date, or NULL when the field is empty.
   */
  public function getDate(): ?DrupalDateTime;

  /**
   * Sets the 'Date' date.
   *
   * @param string|null $value
   *   The date in the storage format of the field, or NULL to empty the field.
   */
  public function setDate(?string $value): static;

}
