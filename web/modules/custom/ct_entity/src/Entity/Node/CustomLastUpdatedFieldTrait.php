<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Provides the {@see CustomLastUpdatedFieldInterface} methods.
 */
trait CustomLastUpdatedFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getCustomLastUpdated(): ?DrupalDateTime {
    return $this->getFieldDate('field_c_n_custom_last_updated');
  }

  /**
   * {@inheritdoc}
   */
  public function setCustomLastUpdated(?string $value): static {
    $this->set('field_c_n_custom_last_updated', $value);

    return $this;
  }

}
