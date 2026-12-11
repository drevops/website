<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

/**
 * Implements the tagging fields of content items.
 */
trait TagsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTags(): array {
    return array_values((array) $this->get('field_fx_tags'));
  }

  /**
   * {@inheritdoc}
   */
  public function getTagIds(): array {
    return array_keys((array) $this->get('field_fx_tags'));
  }

  /**
   * {@inheritdoc}
   */
  public function setTags(array $values): static {
    $this->set('field_fx_tags', $values);

    return $this;
  }

}
