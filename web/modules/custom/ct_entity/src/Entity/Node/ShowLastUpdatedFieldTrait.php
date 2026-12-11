<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see ShowLastUpdatedFieldInterface} methods.
 */
trait ShowLastUpdatedFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getShowLastUpdated(): bool {
    return $this->getFieldBoolean('field_c_n_show_last_updated');
  }

  /**
   * {@inheritdoc}
   */
  public function setShowLastUpdated(bool $value): static {
    $this->set('field_c_n_show_last_updated', $value);

    return $this;
  }

}
