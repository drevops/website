<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_do_n_role'.
 */
interface RolesFieldInterface {

  /**
   * Gets the roles.
   *
   * @return string[]
   *   The roles, empty when the field is empty.
   */
  public function getRoles(): array;

  /**
   * Sets the roles.
   *
   * @param string[] $values
   *   The roles.
   *
   * @return $this
   */
  public function setRoles(array $values): static;

}
