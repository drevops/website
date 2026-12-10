<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Media;

use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;

/**
 * Defines a media item with 'field_c_m_image'.
 */
interface ImageFieldInterface {

  /**
   * Gets the image field item.
   *
   * @return \Drupal\image\Plugin\Field\FieldType\ImageItem|null
   *   The item carrying the file, its alt text and its dimensions, or NULL
   *   when the field is empty.
   */
  public function getImageItem(): ?ImageItem;

  /**
   * Sets the image file and its alt text.
   *
   * @param \Drupal\file\FileInterface $file
   *   The image file.
   * @param string $alt
   *   The alt text.
   *
   * @return $this
   */
  public function setImage(FileInterface $file, string $alt = ''): static;

}
