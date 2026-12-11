<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Provides the {@see OembedVideoFieldInterface} methods.
 */
trait OembedVideoFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getOembedVideo(): ?string {
    return $this->getFieldString('field_c_m_oembed_video');
  }

  /**
   * {@inheritdoc}
   */
  public function setOembedVideo(?string $value): static {
    $this->set('field_c_m_oembed_video', $value);

    return $this;
  }

}
