<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_links'.
 */
interface LinksFieldInterface {

  /**
   * Gets the 'Links' links.
   *
   * @return \Drupal\link\LinkItemInterface[]
   *   The link items, in field order.
   */
  public function getLinks(): array;

  /**
   * Sets the 'Links' links.
   *
   * @param array<int, array{uri: string, title?: string}> $values
   *   The links, each with a URI and optional title.
   */
  public function setLinks(array $values): static;

}
