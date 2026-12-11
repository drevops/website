<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\link\LinkItemInterface;

/**
 * Provides the link fields of content blocks.
 *
 * Implements \Drupal\ct_entity\Entity\LinkFieldInterface by reading
 * 'field_c_b_link'.
 *
 * @generated bundle_class_generator
 */
trait LinkFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_b_link')]
  public function getLink(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_b_link')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_b_link')]
  public function setLink(string $uri, string $title = ''): static {
    $this->set('field_c_b_link', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
