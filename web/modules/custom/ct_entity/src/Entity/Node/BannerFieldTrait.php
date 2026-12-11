<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\media\MediaInterface;

/**
 * Provides the banner appearance fields of content items.
 *
 * Implements \Drupal\ct_entity\Entity\BannerFieldInterface by reading
 * 'field_c_n_banner_type', 'field_c_n_banner_theme',
 * 'field_c_n_banner_background', 'field_c_n_banner_featured_image' and
 * 'field_c_n_banner_blend_mode'.
 *
 * @generated bundle_class_generator
 */
trait BannerFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_type')]
  public function getBannerType(): ?string {
    return $this->getFieldString('field_c_n_banner_type');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_type')]
  public function setBannerType(?string $value): static {
    $this->set('field_c_n_banner_type', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_theme')]
  public function getBannerTheme(): ?string {
    return $this->getFieldString('field_c_n_banner_theme');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_theme')]
  public function setBannerTheme(?string $value): static {
    $this->set('field_c_n_banner_theme', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_background')]
  public function getBannerBackground(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_n_banner_background');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_background')]
  public function setBannerBackground(?MediaInterface $value): static {
    $this->set('field_c_n_banner_background', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_featured_image')]
  public function getBannerFeaturedImage(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_n_banner_featured_image');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_featured_image')]
  public function setBannerFeaturedImage(?MediaInterface $value): static {
    $this->set('field_c_n_banner_featured_image', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_blend_mode')]
  public function getBannerBlendMode(): ?string {
    return $this->getFieldString('field_c_n_banner_blend_mode');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_blend_mode')]
  public function setBannerBlendMode(?string $value): static {
    $this->set('field_c_n_banner_blend_mode', $value);

    return $this;
  }

}
