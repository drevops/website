<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Provides the {@see ViewLinkFieldInterface} methods.
 */
trait ViewLinkFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getViewLink(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_view_link')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setViewLink(string $uri, string $title = ''): static {
    $this->set('field_c_p_view_link', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
