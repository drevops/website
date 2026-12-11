<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

use Drupal\media\MediaInterface;

/**
 * Defines the banner appearance fields of content items and content blocks.
 *
 * @generated bundle_class_generator
 */
interface BannerFieldInterface {

  /**
   * Gets the 'Banner type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getBannerType(): ?string;

  /**
   * Sets the 'Banner type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setBannerType(?string $value): static;

  /**
   * Gets the 'Banner theme' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getBannerTheme(): ?string;

  /**
   * Sets the 'Banner theme' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setBannerTheme(?string $value): static;

  /**
   * Gets the entity 'Banner background' references.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getBannerBackground(): ?MediaInterface;

  /**
   * Sets the entity 'Banner background' references.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setBannerBackground(?MediaInterface $value): static;

  /**
   * Gets the entity 'Banner featured image' references.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getBannerFeaturedImage(): ?MediaInterface;

  /**
   * Sets the entity 'Banner featured image' references.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setBannerFeaturedImage(?MediaInterface $value): static;

  /**
   * Gets the 'Banner background blend  mode' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getBannerBlendMode(): ?string;

  /**
   * Sets the 'Banner background blend  mode' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setBannerBlendMode(?string $value): static;

}
