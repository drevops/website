<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;

/**
 * Provides the {@see IconFieldInterface} methods.
 */
trait IconFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getIcon(): ?FileInterface {
    $entity = $this->getFieldReferencedEntity('field_c_m_icon');

    return $entity instanceof FileInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setIcon(?FileInterface $value): static {
    $this->set('field_c_m_icon', $value);

    return $this;
  }

}
