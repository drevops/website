<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\link\LinkItemInterface;

/**
 * Defines a content block with 'field_c_b_link'.
 */
interface LinkFieldInterface {

  /**
   * Gets the 'Link' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getLink(): ?LinkItemInterface;

  /**
   * Sets the 'Link' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setLink(string $uri, string $title = ''): static;

}
