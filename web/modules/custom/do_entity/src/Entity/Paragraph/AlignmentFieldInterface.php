<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_p_alignment'.
 */
interface AlignmentFieldInterface {

  /**
   * Gets the alignment.
   *
   * @return string|null
   *   The alignment, or NULL when the field is empty.
   */
  public function getAlignment(): ?string;

  /**
   * Sets the alignment.
   *
   * @param string|null $value
   *   The alignment, or NULL to empty the field.
   */
  public function setAlignment(?string $value): static;

}
