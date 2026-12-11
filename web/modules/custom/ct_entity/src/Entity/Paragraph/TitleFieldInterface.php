<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines the title fields of paragraphs.
 *
 * @generated bundle_class_generator
 */
interface TitleFieldInterface {

  /**
   * Gets the 'Title' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getTitle(): ?string;

  /**
   * Sets the 'Title' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setTitle(?string $value): static;

}
