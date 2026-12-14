<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Provides the date fields of paragraphs.
 *
 * Implements DateFieldInterface by reading 'field_c_p_date'.
 */
trait DateFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getDate(): ?DrupalDateTime {
    return $this->getFieldDate('field_c_p_date');
  }

  /**
   * {@inheritdoc}
   */
  public function setDate(?string $value): static {
    $this->set('field_c_p_date', $value);

    return $this;
  }

}
