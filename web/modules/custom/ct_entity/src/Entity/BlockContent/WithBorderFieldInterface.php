<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Defines a content block with 'field_c_b_with_border'.
 */
interface WithBorderFieldInterface {

  /**
   * Checks the 'With border' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getWithBorder(): bool;

  /**
   * Sets the 'With border' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setWithBorder(bool $value): static;

}
