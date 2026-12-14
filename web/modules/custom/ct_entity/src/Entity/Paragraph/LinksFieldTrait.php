<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the links fields of paragraphs.
 *
 * Implements LinksFieldInterface by reading 'field_c_p_links'.
 */
trait LinksFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getLinks(): array {
    return $this->getFieldLinks('field_c_p_links');
  }

  /**
   * {@inheritdoc}
   */
  public function setLinks(array $values): static {
    $this->set('field_c_p_links', array_values($values));

    return $this;
  }

}
