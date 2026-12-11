<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Provides the {@see EmbedUrlFieldInterface} methods.
 */
trait EmbedUrlFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getEmbedUrl(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_embed_url')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setEmbedUrl(string $uri, string $title = ''): static {
    $this->set('field_c_p_embed_url', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
