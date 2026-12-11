<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_expand'.
 */
interface ExpandFieldInterface {

  /**
   * Checks the 'Expand all' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getExpand(): bool;

  /**
   * Sets the 'Expand all' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setExpand(bool $value): static;

}
