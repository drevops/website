<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Provides the {@see SizeFieldInterface} methods.
 */
trait SizeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSize(): ?string {
    return $this->getFieldString('field_p_size');
  }

  /**
   * {@inheritdoc}
   */
  public function setSize(?string $value): static {
    $this->set('field_p_size', $value);

    return $this;
  }

}
