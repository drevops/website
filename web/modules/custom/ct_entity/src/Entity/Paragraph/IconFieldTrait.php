<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\media\MediaInterface;

/**
 * Provides the icon fields of paragraphs.
 *
 * Implements IconFieldInterface by reading 'field_c_p_icon'.
 *
 * @generated bundle_class_generator
 */
trait IconFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_icon')]
  public function getIcon(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_p_icon');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_icon')]
  public function setIcon(?MediaInterface $value): static {
    $this->set('field_c_p_icon', $value);

    return $this;
  }

}
