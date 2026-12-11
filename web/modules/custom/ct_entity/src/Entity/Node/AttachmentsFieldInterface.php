<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_attachments'.
 */
interface AttachmentsFieldInterface {

  /**
   * Gets the entities 'Attachments' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getAttachments(): array;

  /**
   * Sets the entities 'Attachments' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setAttachments(array $values): static;

}
