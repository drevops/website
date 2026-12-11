<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_fill_width'.
 */
interface ListFillWidthFieldInterface {

  /**
   * Checks the 'Fill width in the last row' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getListFillWidth(): bool;

  /**
   * Sets the 'Fill width in the last row' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setListFillWidth(bool $value): static;

}
