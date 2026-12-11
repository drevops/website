<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the hide tags fields of content items.
 *
 * Implements HideTagsFieldInterface by reading 'field_c_n_hide_tags'.
 */
trait HideTagsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getHideTags(): bool {
    return $this->getFieldBoolean('field_c_n_hide_tags');
  }

  /**
   * {@inheritdoc}
   */
  public function setHideTags(bool $value): static {
    $this->set('field_c_n_hide_tags', $value);

    return $this;
  }

}
