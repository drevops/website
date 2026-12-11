<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see WidthFieldInterface} methods.
 */
trait WidthFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getWidth(): ?string {
    return $this->getFieldString('field_c_p_width');
  }

  /**
   * {@inheritdoc}
   */
  public function setWidth(?string $value): static {
    $this->set('field_c_p_width', $value);

    return $this;
  }

}
