<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\media\MediaInterface;

/**
 * Provides the {@see AttachmentsFieldInterface} methods.
 */
trait AttachmentsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getAttachments(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_attachments'), static fn(mixed $entity): bool => $entity instanceof MediaInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setAttachments(array $values): static {
    $this->set('field_c_p_attachments', array_values($values));

    return $this;
  }

}
