<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_site_sections'.
 */
interface ListSiteSectionsFieldInterface {

  /**
   * Gets the listed site sections.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The listed site sections, keyed by field delta.
   */
  public function getListSiteSections(): array;

  /**
   * Gets the IDs of the listed site sections without loading them.
   *
   * @return int[]
   *   The target IDs, in field order.
   */
  public function getListSiteSectionIds(): array;

  /**
   * Sets the listed site sections.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The listed site sections.
   *
   * @return $this
   */
  public function setListSiteSections(array $values): static;

}
