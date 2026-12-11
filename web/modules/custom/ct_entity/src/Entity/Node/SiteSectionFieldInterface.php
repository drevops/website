<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\taxonomy\TermInterface;

/**
 * Defines a node with 'field_c_n_site_section'.
 */
interface SiteSectionFieldInterface {

  /**
   * Gets the entity 'Site section' references.
   *
   * @return \Drupal\taxonomy\TermInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getSiteSection(): ?TermInterface;

  /**
   * Sets the entity 'Site section' references.
   *
   * @param \Drupal\taxonomy\TermInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setSiteSection(?TermInterface $value): static;

}
