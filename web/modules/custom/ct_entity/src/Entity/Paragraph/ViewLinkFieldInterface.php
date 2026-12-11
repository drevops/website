<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Defines a paragraph with 'field_c_p_view_link'.
 */
interface ViewLinkFieldInterface {

  /**
   * Gets the 'View link' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getViewLink(): ?LinkItemInterface;

  /**
   * Sets the 'View link' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setViewLink(string $uri, string $title = ''): static;

}
