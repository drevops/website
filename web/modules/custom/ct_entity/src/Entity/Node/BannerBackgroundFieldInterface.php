<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Defines a node with 'field_c_n_banner_background'.
 */
interface BannerBackgroundFieldInterface {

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

}
