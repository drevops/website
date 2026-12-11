<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see MessageTypeFieldInterface} methods.
 */
trait MessageTypeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getMessageType(): ?string {
    return $this->getFieldString('field_c_p_message_type');
  }

  /**
   * {@inheritdoc}
   */
  public function setMessageType(?string $value): static {
    $this->set('field_c_p_message_type', $value);

    return $this;
  }

}
