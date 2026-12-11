<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Defines a media item with 'field_c_m_transcript'.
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

}
