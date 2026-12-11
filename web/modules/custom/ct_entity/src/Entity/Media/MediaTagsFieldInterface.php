<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Defines the media tags fields of media items.
 *
 * @generated bundle_class_generator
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
