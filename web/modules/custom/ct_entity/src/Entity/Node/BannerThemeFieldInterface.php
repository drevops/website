<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_banner_theme'.
 */
interface BannerThemeFieldInterface {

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

}
