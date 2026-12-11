<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListFiltersExpFieldInterface} methods.
 */
trait ListFiltersExpFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListFiltersExp(): array {
    return $this->getFieldStrings('field_c_p_list_filters_exp');
  }

  /**
   * {@inheritdoc}
   */
  public function setListFiltersExp(array $values): static {
    $this->set('field_c_p_list_filters_exp', array_values($values));

    return $this;
  }

}
