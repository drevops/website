<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Provides the date fields of paragraphs.
 *
 * Implements DateFieldInterface by reading 'field_c_p_date'.
 *
 * @generated bundle_class_generator
 */
trait DateFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_date')]
  public function getDate(): ?DrupalDateTime {
    return $this->getFieldDate('field_c_p_date');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_date')]
  public function setDate(?string $value): static {
    $this->set('field_c_p_date', $value);

    return $this;
  }

}
