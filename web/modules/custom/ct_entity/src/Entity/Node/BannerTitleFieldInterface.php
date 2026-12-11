<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_banner_title'.
 */
interface BannerTitleFieldInterface {

  /**
   * Gets the 'Banner title' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getBannerTitle(): ?string;

  /**
   * Sets the 'Banner title' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setBannerTitle(?string $value): static;

}
