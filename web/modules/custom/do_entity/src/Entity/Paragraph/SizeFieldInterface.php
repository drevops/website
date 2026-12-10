<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_p_size'.
 */
interface SizeFieldInterface {

  /**
   * Gets the size.
   *
   * @return string|null
   *   The size, or NULL when the field is empty.
   */
  public function getSize(): ?string;

  /**
   * Sets the size.
   *
   * @param string|null $value
   *   The size, or NULL to empty the field.
   */
  public function setSize(?string $value): static;

}
