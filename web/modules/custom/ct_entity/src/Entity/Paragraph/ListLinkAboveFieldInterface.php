<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Defines a paragraph with 'field_c_p_list_link_above'.
 */
interface ListLinkAboveFieldInterface {

  /**
   * Gets the 'Link above' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getListLinkAbove(): ?LinkItemInterface;

  /**
   * Sets the 'Link above' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setListLinkAbove(string $uri, string $title = ''): static;

}
