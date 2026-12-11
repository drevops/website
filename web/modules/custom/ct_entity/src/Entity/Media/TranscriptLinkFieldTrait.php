<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\link\LinkItemInterface;

/**
 * Provides the {@see TranscriptLinkFieldInterface} methods.
 */
trait TranscriptLinkFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTranscriptLink(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_m_transcript_link')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setTranscriptLink(string $uri, string $title = ''): static {
    $this->set('field_c_m_transcript_link', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
