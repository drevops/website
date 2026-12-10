<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_content'.
 */
interface ContentFieldInterface {

  /**
   * Gets the content markup.
   *
   * @return string|null
   *   The unfiltered content, or NULL when the field is empty.
   */
  public function getContent(): ?string;

  /**
   * Sets the content.
   *
   * @param string|null $value
   *   The content markup, or NULL to empty the field.
   * @param string|null $format
   *   The text format ID, or NULL for the fallback format.
   *
   * @return $this
   */
  public function setContent(?string $value, ?string $format = NULL): static;

}
