<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see SubtitleFieldInterface} methods.
 */
trait SubtitleFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSubtitle(): ?string {
    return $this->getFieldString('field_c_p_subtitle');
  }

  /**
   * {@inheritdoc}
   */
  public function setSubtitle(?string $value): static {
    $this->set('field_c_p_subtitle', $value);

    return $this;
  }

}
