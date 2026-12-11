<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\link\LinkItemInterface;

/**
 * Defines a media item with 'field_c_m_transcript_link'.
 */
interface TranscriptLinkFieldInterface {

  /**
   * Gets the 'Transcript link' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getTranscriptLink(): ?LinkItemInterface;

  /**
   * Sets the 'Transcript link' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setTranscriptLink(string $uri, string $title = ''): static;

}
