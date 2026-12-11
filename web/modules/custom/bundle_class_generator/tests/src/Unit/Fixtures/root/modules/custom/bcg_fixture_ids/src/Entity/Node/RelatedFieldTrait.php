<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_ids\Entity\Node;

/**
 * Provides the related fields of content items.
 */
trait RelatedFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getRelated(): array {
    return $this->get('field_fx_related')->referencedEntities();
  }

  /**
   * {@inheritdoc}
   */
  public function getRelatedKeys(): array {
    return array_column($this->get('field_fx_related')->getValue(), 'target_id');
  }

  /**
   * {@inheritdoc}
   */
  public function setRelated(array $values): static {
    $this->set('field_fx_related', $values);

    return $this;
  }

}
