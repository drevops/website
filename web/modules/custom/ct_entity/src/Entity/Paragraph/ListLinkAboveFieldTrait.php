<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Provides the {@see ListLinkAboveFieldInterface} methods.
 */
trait ListLinkAboveFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListLinkAbove(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_list_link_above')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setListLinkAbove(string $uri, string $title = ''): static {
    $this->set('field_c_p_list_link_above', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
