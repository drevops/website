<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\link\LinkItemInterface;

/**
 * Defines the transcript fields of media items.
 *
 * @generated bundle_class_generator
 */
interface TranscriptFieldInterface {

  /**
   * Gets the 'Transcript' markup.
   *
   * @return string|null
   *   The unfiltered markup, or NULL when the field is empty.
   */
  public function getTranscript(): ?string;

  /**
   * Sets the 'Transcript' markup.
   *
   * @param string|null $value
   *   The markup, or NULL to empty the field.
   * @param string|null $format
   *   The text format ID, or NULL for the fallback format.
   */
  public function setTranscript(?string $value, ?string $format = NULL): static;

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
