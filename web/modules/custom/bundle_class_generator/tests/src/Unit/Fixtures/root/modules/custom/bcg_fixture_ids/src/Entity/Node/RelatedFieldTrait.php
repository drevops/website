<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_ids\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the related fields of content items.
 *
 * @generated bundle_class_generator
 */
trait RelatedFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_fx_related')]
  public function getRelated(): array {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_fx_related')]
  public function getRelatedKeys(): array {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_fx_related')]
  public function setRelated(array $values): static {
    return $this;
  }

}
