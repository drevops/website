<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_c_n_hide_tags'.
 */
interface HideTagsFieldInterface {

  /**
   * Checks whether the topic tags are hidden.
   *
   * @return bool
   *   TRUE when the topic tags are hidden.
   */
  public function getHideTags(): bool;

  /**
   * Sets whether the topic tags are hidden.
   *
   * @param bool $value
   *   TRUE when the topic tags are hidden.
   *
   * @return $this
   */
  public function setHideTags(bool $value): static;

}
