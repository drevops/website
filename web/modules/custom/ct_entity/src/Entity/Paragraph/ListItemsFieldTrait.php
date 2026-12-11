<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\paragraphs\ParagraphInterface as UpstreamParagraphInterface;

/**
 * Provides the list items fields of paragraphs.
 *
 * Implements ListItemsFieldInterface by reading 'field_c_p_list_items'.
 */
trait ListItemsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListItems(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_list_items'), static fn(mixed $entity): bool => $entity instanceof UpstreamParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setListItems(array $values): static {
    $this->set('field_c_p_list_items', array_values($values));

    return $this;
  }

}
