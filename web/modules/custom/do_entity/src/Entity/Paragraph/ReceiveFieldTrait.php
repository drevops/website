<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Provides the {@see ReceiveFieldInterface} methods.
 */
trait ReceiveFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getReceive(): ?string {
    return $this->getFieldString('field_p_receive');
  }

  /**
   * {@inheritdoc}
   */
  public function setReceive(?string $value): static {
    $this->set('field_p_receive', $value);

    return $this;
  }

}
