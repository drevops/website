<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Defines a paragraph with 'field_c_p_list_link_below'.
 */
interface ListLinkBelowFieldInterface {

  /**
   * Gets the 'Link below' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getListLinkBelow(): ?LinkItemInterface;

  /**
   * Sets the 'Link below' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setListLinkBelow(string $uri, string $title = ''): static;

}
