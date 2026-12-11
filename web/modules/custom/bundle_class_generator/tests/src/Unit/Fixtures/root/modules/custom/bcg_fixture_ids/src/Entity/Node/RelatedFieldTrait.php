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
   * Sets the related content and its fallback together.
   *
   * @param array<int, mixed> $values
   *   The related content.
   */
  public function setRelatedPair(array $values): static {
    $this->set('field_fx_related', $values);
    $this->set('field_fx_fallback', $values);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function setRelated(array $values): static {
    $this->set('field_fx_related', $values);

    return $this;
  }

}
