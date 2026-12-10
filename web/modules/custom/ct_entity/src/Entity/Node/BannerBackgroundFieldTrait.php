<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\media\MediaInterface;

/**
 * Provides the {@see BannerBackgroundFieldInterface} methods.
 */
trait BannerBackgroundFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerBackground(): ?MediaInterface {
    $entity = $this->getFieldReferencedEntity('field_c_n_banner_background');

    return $entity instanceof MediaInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerBackground(?MediaInterface $value): static {
    $this->set('field_c_n_banner_background', $value);

    return $this;
  }

}
