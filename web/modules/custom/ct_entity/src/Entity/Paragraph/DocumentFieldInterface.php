<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_document'.
 */
interface DocumentFieldInterface {

  /**
   * Gets the entities 'Document' references.
   *
   * @return \Drupal\media\MediaInterface[]
   *   The entities, keyed by field delta.
   */
  public function getDocument(): array;

  /**
   * Sets the entities 'Document' references.
   *
   * @param \Drupal\media\MediaInterface[] $values
   *   The entities.
   */
  public function setDocument(array $values): static;

}
