<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_message_type'.
 */
interface MessageTypeFieldInterface {

  /**
   * Gets the 'Type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getMessageType(): ?string;

  /**
   * Sets the 'Type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setMessageType(?string $value): static;

}
