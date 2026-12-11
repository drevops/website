<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Defines a media item with 'field_c_m_media_tags'.
 */
interface MediaTagsFieldInterface {

  /**
   * Gets the entities 'Media tags' references.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The entities, keyed by field delta.
   */
  public function getMediaTags(): array;

  /**
   * Sets the entities 'Media tags' references.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The entities.
   */
  public function setMediaTags(array $values): static;

}
