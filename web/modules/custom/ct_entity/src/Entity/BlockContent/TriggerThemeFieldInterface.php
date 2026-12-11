<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Defines a content block with 'field_c_b_trigger_theme'.
 */
interface TriggerThemeFieldInterface {

  /**
   * Gets the 'Trigger theme' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getTriggerTheme(): ?string;

  /**
   * Sets the 'Trigger theme' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setTriggerTheme(?string $value): static;

}
