<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_do_n_client'.
 */
interface ClientFieldInterface {

  /**
   * Gets the client.
   *
   * @return string|null
   *   The client, or NULL when the field is empty.
   */
  public function getClient(): ?string;

  /**
   * Sets the client.
   *
   * @param string|null $value
   *   The client, or NULL to empty the field.
   *
   * @return $this
   */
  public function setClient(?string $value): static;

}
