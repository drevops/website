<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see SummaryFieldInterface} methods.
 */
trait SummaryFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSummary(): ?string {
    return $this->getFieldString('field_c_n_summary');
  }

  /**
   * {@inheritdoc}
   */
  public function setSummary(?string $value): static {
    $this->set('field_c_n_summary', $value);

    return $this;
  }

}
