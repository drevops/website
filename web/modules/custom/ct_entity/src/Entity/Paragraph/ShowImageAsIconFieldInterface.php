<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_show_image_as_icon'.
 */
interface ShowImageAsIconFieldInterface {

  /**
   * Checks the 'Show image as icon' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getShowImageAsIcon(): bool;

  /**
   * Sets the 'Show image as icon' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setShowImageAsIcon(bool $value): static;

}
