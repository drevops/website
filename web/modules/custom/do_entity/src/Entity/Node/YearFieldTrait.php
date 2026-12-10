<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

/**
 * Provides the {@see YearFieldInterface} methods.
 */
trait YearFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getYear(): ?int {
    return $this->getFieldInteger('field_do_n_year');
  }

  /**
   * {@inheritdoc}
   */
  public function setYear(?int $value): static {
    $this->set('field_do_n_year', $value);

    return $this;
  }

}
