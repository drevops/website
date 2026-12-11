<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\media\MediaInterface;

/**
 * Provides the icon fields of paragraphs.
 *
 * Implements IconFieldInterface by reading 'field_c_p_icon'.
 */
trait IconFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getIcon(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_p_icon');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setIcon(?MediaInterface $value): static {
    $this->set('field_c_p_icon', $value);

    return $this;
  }

}
