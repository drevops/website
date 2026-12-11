<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_hide_tags'.
 */
interface HideTagsFieldInterface {

  /**
   * Checks the 'Hide tags' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getHideTags(): bool;

  /**
   * Sets the 'Hide tags' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setHideTags(bool $value): static;

}
