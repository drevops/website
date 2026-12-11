<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\taxonomy\TermInterface;

/**
 * Provides the {@see MediaTagsFieldInterface} methods.
 */
trait MediaTagsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getMediaTags(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_m_media_tags'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setMediaTags(array $values): static {
    $this->set('field_c_m_media_tags', array_values($values));

    return $this;
  }

}
