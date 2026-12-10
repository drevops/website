<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\link\LinkItemInterface;

/**
 * Defines a node with 'field_do_n_live_url'.
 */
interface LiveUrlFieldInterface {

  /**
   * Gets the live site link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The live site link, or NULL when the field is empty.
   */
  public function getLiveUrl(): ?LinkItemInterface;

  /**
   * Sets the live site link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   *
   * @return $this
   */
  public function setLiveUrl(string $uri, string $title = ''): static;

}
