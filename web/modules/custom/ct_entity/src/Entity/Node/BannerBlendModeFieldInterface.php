<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_banner_blend_mode'.
 */
interface BannerBlendModeFieldInterface {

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
