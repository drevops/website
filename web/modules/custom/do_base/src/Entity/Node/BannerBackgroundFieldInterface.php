<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Defines a node with 'field_c_n_banner_background'.
 */
interface BannerBackgroundFieldInterface {

  /**
   * Gets the banner background.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The banner background, or NULL when the field is empty or the entity is
   *   gone.
   */
  public function getBannerBackground(): ?MediaInterface;

  /**
   * Sets the banner background.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The banner background, or NULL to empty the field.
   *
   * @return $this
   */
  public function setBannerBackground(?MediaInterface $value): static;

}
