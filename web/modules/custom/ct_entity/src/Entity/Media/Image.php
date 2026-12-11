<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;

/**
 * Bundle class for the 'Image' media type.
 *
 * @generated bundle_class_generator
 */
class Image extends AbstractMedia implements MediaTagsFieldInterface {

  use MediaTagsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_image';

  /**
   * Gets the 'Caption' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_m_caption')]
  public function getCaption(): ?string {
    return $this->getFieldString('field_c_m_caption');
  }

  /**
   * Sets the 'Caption' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_m_caption')]
  public function setCaption(?string $value): static {
    $this->set('field_c_m_caption', $value);

    return $this;
  }

  /**
   * Gets the 'Image' image.
   *
   * @return \Drupal\image\Plugin\Field\FieldType\ImageItem|null
   *   The item carrying the file and its alternative text, or NULL when the
   *   field is empty.
   */
  #[ReadsField('field_c_m_image')]
  public function getImage(): ?ImageItem {
    $item = $this->getFieldItems('field_c_m_image')?->first();

    return $item instanceof ImageItem && !$item->isEmpty() ? $item : NULL;
  }

  /**
   * Sets the 'Image' image.
   *
   * @param \Drupal\file\FileInterface|null $file
   *   The image file, or NULL to empty the field.
   * @param string $alt
   *   The alternative text.
   */
  #[ReadsField('field_c_m_image')]
  public function setImage(?FileInterface $file, string $alt = ''): static {
    $this->set('field_c_m_image', $file instanceof FileInterface ? ['target_id' => $file->id(), 'alt' => $alt] : NULL);

    return $this;
  }

}
