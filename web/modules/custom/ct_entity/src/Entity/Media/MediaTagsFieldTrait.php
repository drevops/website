<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\taxonomy\TermInterface;

/**
 * Provides the media tags fields of media items.
 *
 * Implements MediaTagsFieldInterface by reading 'field_c_m_media_tags'.
 *
 * @generated bundle_class_generator
 */
trait MediaTagsFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_m_media_tags')]
  public function getMediaTags(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_m_media_tags'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_m_media_tags')]
  public function setMediaTags(array $values): static {
    $this->set('field_c_m_media_tags', array_values($values));

    return $this;
  }

}
