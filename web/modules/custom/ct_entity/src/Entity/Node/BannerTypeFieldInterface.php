<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_banner_type'.
 */
interface BannerTypeFieldInterface {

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

}
