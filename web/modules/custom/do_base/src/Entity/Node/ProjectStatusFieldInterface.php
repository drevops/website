<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_do_n_status'.
 */
interface ProjectStatusFieldInterface {

  /**
   * Gets the stored key of the project status.
   *
   * @return string|null
   *   The allowed-value key, or NULL when the field is empty.
   */
  public function getProjectStatus(): ?string;

  /**
   * Gets the label of the project status.
   *
   * @return string|null
   *   The label of the stored key, the key itself when it is no longer an
   *   allowed value, or NULL when the field is empty.
   */
  public function getProjectStatusLabel(): ?string;

  /**
   * Sets the project status.
   *
   * @param string|null $value
   *   The allowed-value key, or NULL to empty the field.
   *
   * @return $this
   */
  public function setProjectStatus(?string $value): static;

}
