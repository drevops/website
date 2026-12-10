<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_summary'.
 */
interface SummaryFieldInterface {

  /**
   * Gets the summary.
   *
   * @return string|null
   *   The summary, or NULL when the field is empty.
   */
  public function getSummaryText(): ?string;

  /**
   * Sets the summary.
   *
   * @param string|null $value
   *   The summary, or NULL to empty the field.
   *
   * @return $this
   */
  public function setSummaryText(?string $value): static;

}
