<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\media\MediaInterface;

/**
 * Provides the thumbnail fields of content items.
 *
 * Implements ThumbnailFieldInterface by reading 'field_c_n_thumbnail'.
 *
 * @generated bundle_class_generator
 */
trait ThumbnailFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_thumbnail')]
  public function getThumbnail(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_n_thumbnail');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_thumbnail')]
  public function setThumbnail(?MediaInterface $value): static {
    $this->set('field_c_n_thumbnail', $value);

    return $this;
  }

}
