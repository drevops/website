<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Provides the {@see TranscriptFieldInterface} methods.
 */
trait TranscriptFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTranscript(): ?string {
    return $this->getFieldString('field_c_m_transcript');
  }

  /**
   * {@inheritdoc}
   */
  public function setTranscript(?string $value, ?string $format = NULL): static {
    $this->set('field_c_m_transcript', $value === NULL ? NULL : ['value' => $value, 'format' => $format]);

    return $this;
  }

}
