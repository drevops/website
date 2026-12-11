<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Provides the {@see TriggerThemeFieldInterface} methods.
 */
trait TriggerThemeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTriggerTheme(): ?string {
    return $this->getFieldString('field_c_b_trigger_theme');
  }

  /**
   * {@inheritdoc}
   */
  public function setTriggerTheme(?string $value): static {
    $this->set('field_c_b_trigger_theme', $value);

    return $this;
  }

}
