<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

use Drupal\link\LinkItemInterface;

/**
 * Defines the link fields of content blocks and paragraphs.
 *
 * @generated bundle_class_generator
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
