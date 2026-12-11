<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the links fields of paragraphs.
 *
 * Implements LinksFieldInterface by reading 'field_c_p_links'.
 *
 * @generated bundle_class_generator
 */
trait LinksFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_links')]
  public function getLinks(): array {
    return $this->getFieldLinks('field_c_p_links');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_links')]
  public function setLinks(array $values): static {
    $this->set('field_c_p_links', array_values($values));

    return $this;
  }

}
