<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_p_receive'.
 */
interface ReceiveFieldInterface {

  /**
   * Gets the outcome text.
   *
   * @return string|null
   *   The outcome text, or NULL when the field is empty.
   */
  public function getReceive(): ?string;

  /**
   * Sets the outcome text.
   *
   * @param string|null $value
   *   The outcome text, or NULL to empty the field.
   *
   * @return $this
   */
  public function setReceive(?string $value): static;

}
