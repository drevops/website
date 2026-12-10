<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

/**
 * Provides the {@see ClientFieldInterface} methods.
 */
trait ClientFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getClient(): ?string {
    return $this->getFieldString('field_do_n_client');
  }

  /**
   * {@inheritdoc}
   */
  public function setClient(?string $value): static {
    $this->set('field_do_n_client', $value);

    return $this;
  }

}
