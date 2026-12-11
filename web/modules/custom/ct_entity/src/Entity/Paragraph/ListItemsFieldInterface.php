<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines the list items fields of paragraphs.
 *
 * @generated bundle_class_generator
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
