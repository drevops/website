<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Defines a paragraph with 'field_c_p_embed_url'.
 */
interface EmbedUrlFieldInterface {

  /**
   * Gets the 'Embed URL' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getEmbedUrl(): ?LinkItemInterface;

  /**
   * Sets the 'Embed URL' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setEmbedUrl(string $uri, string $title = ''): static;

}
