<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_list_items'.
 */
interface ListItemsFieldInterface {

  /**
   * Gets the list items.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The list items, keyed by field delta.
   */
  public function getListItems(): array;

  /**
   * Sets the list items.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The list items.
   *
   * @return $this
   */
  public function setListItems(array $values): static;

}
