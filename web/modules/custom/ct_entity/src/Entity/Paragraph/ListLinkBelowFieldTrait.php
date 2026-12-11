<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Provides the {@see ListLinkBelowFieldInterface} methods.
 */
trait ListLinkBelowFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListLinkBelow(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_list_link_below')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setListLinkBelow(string $uri, string $title = ''): static {
    $this->set('field_c_p_list_link_below', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
