<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem;

/**
 * Provides the date range fields of paragraphs.
 *
 * Implements \Drupal\ct_entity\Entity\DateRangeFieldInterface by reading
 * 'field_c_p_date_range'.
 *
 * @generated bundle_class_generator
 */
trait DateRangeFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_date_range')]
  public function getDateRange(): ?DateRangeItem {
    $item = $this->getFieldItems('field_c_p_date_range')?->first();

    return $item instanceof DateRangeItem && !$item->isEmpty() ? $item : NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_date_range')]
  public function setDateRange(?string $start, ?string $end = NULL): static {
    if ($start !== NULL && $end === NULL) {
      throw new \InvalidArgumentException('A date range needs an end.');
    }

    $this->set('field_c_p_date_range', $start === NULL ? NULL : ['value' => $start, 'end_value' => $end]);

    return $this;
  }

}
