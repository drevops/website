<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem;

/**
 * Provides the date range fields of paragraphs.
 *
 * Implements \Drupal\ct_entity\Entity\DateRangeFieldInterface by reading
 * 'field_c_p_date_range'.
 */
trait DateRangeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getDateRange(): ?DateRangeItem {
    $item = $this->getFieldItems('field_c_p_date_range')?->first();

    return $item instanceof DateRangeItem && !$item->isEmpty() ? $item : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setDateRange(?string $start, ?string $end = NULL): static {
    if ($start !== NULL && $end === NULL) {
      throw new \InvalidArgumentException('A date range needs an end.');
    }

    $this->set('field_c_p_date_range', $start === NULL ? NULL : ['value' => $start, 'end_value' => $end]);

    return $this;
  }

}
