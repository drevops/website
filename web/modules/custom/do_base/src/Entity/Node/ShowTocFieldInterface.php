<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_c_n_show_toc'.
 */
interface ShowTocFieldInterface {

  /**
   * Checks whether the table of contents is shown.
   *
   * @return bool
   *   TRUE when the table of contents is shown.
   */
  public function getShowToc(): bool;

  /**
   * Sets whether the table of contents is shown.
   *
   * @param bool $value
   *   TRUE when the table of contents is shown.
   *
   * @return $this
   */
  public function setShowToc(bool $value): static;

}
