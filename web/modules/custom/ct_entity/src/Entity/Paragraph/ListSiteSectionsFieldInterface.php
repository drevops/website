<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_site_sections'.
 */
interface ListSiteSectionsFieldInterface {

  /**
   * Gets the entities 'Site sections' references.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The entities, keyed by field delta.
   */
  public function getListSiteSections(): array;

  /**
   * Gets the IDs of the entities 'Site sections' references.
   *
   * @return int[]
   *   The target IDs, in field order, without loading the entities.
   */
  public function getListSiteSectionIds(): array;

  /**
   * Sets the entities 'Site sections' references.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The entities.
   */
  public function setListSiteSections(array $values): static;

}
