<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Implements the tagging fields of content items.
 */
trait TagsFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_fx_tags')]
  public function getTags(): array {
    return array_values((array) $this->get('field_fx_tags'));
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_fx_tags')]
  public function getTagIds(): array {
    return array_keys((array) $this->get('field_fx_tags'));
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_fx_tags')]
  public function setTags(array $values): static {
    $this->set('field_fx_tags', $values);

    return $this;
  }

}
