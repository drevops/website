<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_do_n_services'.
 */
interface ServicesFieldInterface {

  /**
   * Gets the services.
   *
   * @return \Drupal\node\NodeInterface[]
   *   The services, keyed by field delta.
   */
  public function getServices(): array;

  /**
   * Sets the services.
   *
   * @param \Drupal\node\NodeInterface[] $values
   *   The services.
   *
   * @return $this
   */
  public function setServices(array $values): static;

}
