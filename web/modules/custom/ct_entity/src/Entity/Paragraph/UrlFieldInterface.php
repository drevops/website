<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_url'.
 */
interface UrlFieldInterface {

  /**
   * Gets the 'URL' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getUrl(): ?string;

  /**
   * Sets the 'URL' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setUrl(?string $value): static;

}
