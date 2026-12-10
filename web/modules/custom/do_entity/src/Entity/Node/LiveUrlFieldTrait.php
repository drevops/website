<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

use Drupal\link\LinkItemInterface;

/**
 * Provides the {@see LiveUrlFieldInterface} methods.
 */
trait LiveUrlFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getLiveUrl(): ?LinkItemInterface {
    return $this->getFieldLinks('field_do_n_live_url')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setLiveUrl(string $uri, string $title = ''): static {
    $this->set('field_do_n_live_url', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
