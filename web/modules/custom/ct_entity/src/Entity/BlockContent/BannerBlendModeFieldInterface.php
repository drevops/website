<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Defines a content block with 'field_c_b_banner_blend_mode'.
 */
interface BannerBlendModeFieldInterface {

  /**
   * Gets the 'Blend mode' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getBannerBlendMode(): ?string;

  /**
   * Sets the 'Blend mode' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setBannerBlendMode(?string $value): static;

}
