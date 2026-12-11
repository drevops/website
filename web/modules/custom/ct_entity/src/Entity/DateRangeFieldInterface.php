<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

use Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem;

/**
 * Defines the date range fields of content items and paragraphs.
 *
 * @generated bundle_class_generator
 */
interface DateRangeFieldInterface {

  /**
   * Gets the 'Date range' date range.
   *
   * @return \Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem|null
   *   The item carrying the start and end dates, or NULL when the field is
   *   empty.
   */
  public function getDateRange(): ?DateRangeItem;

  /**
   * Sets the 'Date range' date range.
   *
   * @param string|null $start
   *   The start in the storage format of the field, or NULL to empty the field.
   * @param string|null $end
   *   The end in the storage format of the field, required with a start.
   *
   * @throws \InvalidArgumentException
   *   When a start is given without an end.
   */
  public function setDateRange(?string $start, ?string $end = NULL): static;

}
