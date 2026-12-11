<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Provides the {@see TriggerTextFieldInterface} methods.
 */
trait TriggerTextFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTriggerText(): ?string {
    return $this->getFieldString('field_c_b_trigger_text');
  }

  /**
   * {@inheritdoc}
   */
  public function setTriggerText(?string $value): static {
    $this->set('field_c_b_trigger_text', $value);

    return $this;
  }

}
