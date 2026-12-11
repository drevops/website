<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Provides the last updated fields of content items.
 *
 * Implements LastUpdatedFieldInterface by reading 'field_c_n_show_last_updated'
 * and 'field_c_n_custom_last_updated'.
 *
 * @generated bundle_class_generator
 */
trait LastUpdatedFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_show_last_updated')]
  public function getShowLastUpdated(): bool {
    return $this->getFieldBoolean('field_c_n_show_last_updated');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_show_last_updated')]
  public function setShowLastUpdated(bool $value): static {
    $this->set('field_c_n_show_last_updated', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_custom_last_updated')]
  public function getCustomLastUpdated(): ?DrupalDateTime {
    return $this->getFieldDate('field_c_n_custom_last_updated');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_custom_last_updated')]
  public function setCustomLastUpdated(?string $value): static {
    $this->set('field_c_n_custom_last_updated', $value);

    return $this;
  }

}
