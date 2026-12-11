<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;

/**
 * Provides the {@see DocumentFieldInterface} methods.
 */
trait DocumentFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getDocument(): ?FileInterface {
    $entity = $this->getFieldReferencedEntity('field_c_m_document');

    return $entity instanceof FileInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setDocument(?FileInterface $value): static {
    $this->set('field_c_m_document', $value);

    return $this;
  }

}
