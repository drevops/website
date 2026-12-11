<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Defines a content block with 'field_c_b_banner_type'.
 */
interface BannerTypeFieldInterface {

  /**
   * Gets the 'Type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getBannerType(): ?string;

  /**
   * Sets the 'Type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setBannerType(?string $value): static;

}
