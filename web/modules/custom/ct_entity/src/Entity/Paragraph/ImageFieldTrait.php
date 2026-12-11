<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\media\MediaInterface;

/**
 * Provides the image fields of paragraphs.
 *
 * Implements ImageFieldInterface by reading 'field_c_p_image'.
 */
trait ImageFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getImage(): ?MediaInterface {
    $images = $this->getImages();

    return $images === [] ? NULL : reset($images);
  }

  /**
   * {@inheritdoc}
   */
  public function getImages(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_image'), static fn(mixed $entity): bool => $entity instanceof MediaInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setImages(array $values): static {
    $this->set('field_c_p_image', array_values($values));

    return $this;
  }

}
