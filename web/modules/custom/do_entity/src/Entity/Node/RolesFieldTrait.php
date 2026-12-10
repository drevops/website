<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

/**
 * Provides the {@see RolesFieldInterface} methods.
 */
trait RolesFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getRoles(): array {
    return $this->getFieldStrings('field_do_n_role');
  }

  /**
   * {@inheritdoc}
   */
  public function setRoles(array $values): static {
    $this->set('field_do_n_role', array_values($values));

    return $this;
  }

}
