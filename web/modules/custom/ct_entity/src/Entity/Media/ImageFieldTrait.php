<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;

/**
 * Provides the {@see ImageFieldInterface} methods.
 */
trait ImageFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getImageItem(): ?ImageItem {
    $item = $this->getFieldItems('field_c_m_image')?->first();

    return $item instanceof ImageItem && !$item->isEmpty() ? $item : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setImage(FileInterface $file, string $alt = ''): static {
    $this->set('field_c_m_image', ['target_id' => $file->id(), 'alt' => $alt]);

    return $this;
  }

}
