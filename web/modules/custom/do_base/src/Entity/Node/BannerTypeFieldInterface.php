<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_c_n_banner_type'.
 */
interface BannerTypeFieldInterface {

  /**
   * Gets the banner type.
   *
   * @return string|null
   *   The banner type, or NULL when the field is empty.
   */
  public function getBannerType(): ?string;

  /**
   * Sets the banner type.
   *
   * @param string|null $value
   *   The banner type, or NULL to empty the field.
   *
   * @return $this
   */
  public function setBannerType(?string $value): static;

}
