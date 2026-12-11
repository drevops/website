<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_attachments'.
 */
interface AttachmentsFieldInterface {

  /**
   * Gets the entities 'Attachments' references.
   *
   * @return \Drupal\media\MediaInterface[]
   *   The entities, keyed by field delta.
   */
  public function getAttachments(): array;

  /**
   * Sets the entities 'Attachments' references.
   *
   * @param \Drupal\media\MediaInterface[] $values
   *   The entities.
   */
  public function setAttachments(array $values): static;

}
