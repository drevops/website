<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_background'.
 */
interface BackgroundFieldInterface {

  /**
   * Checks the 'Background' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getBackground(): bool;

  /**
   * Sets the 'Background' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setBackground(bool $value): static;

}
