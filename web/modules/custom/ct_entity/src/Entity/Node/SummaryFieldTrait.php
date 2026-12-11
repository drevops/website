<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the summary fields of content items.
 *
 * Implements \Drupal\ct_entity\Entity\SummaryFieldInterface by reading
 * 'field_c_n_summary'.
 */
trait SummaryFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSummaryText(): ?string {
    return $this->getFieldString('field_c_n_summary');
  }

  /**
   * {@inheritdoc}
   */
  public function setSummaryText(?string $value): static {
    $this->set('field_c_n_summary', $value);

    return $this;
  }

}
