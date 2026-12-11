<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_items'.
 */
interface ListItemsFieldInterface {

  /**
   * Gets the entities 'List items' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getListItems(): array;

  /**
   * Sets the entities 'List items' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setListItems(array $values): static;

}
