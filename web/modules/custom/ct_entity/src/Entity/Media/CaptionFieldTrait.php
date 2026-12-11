<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Provides the {@see CaptionFieldInterface} methods.
 */
trait CaptionFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getCaption(): ?string {
    return $this->getFieldString('field_c_m_caption');
  }

  /**
   * {@inheritdoc}
   */
  public function setCaption(?string $value): static {
    $this->set('field_c_m_caption', $value);

    return $this;
  }

}
