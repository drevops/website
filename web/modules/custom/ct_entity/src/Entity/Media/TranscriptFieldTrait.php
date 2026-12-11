<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\link\LinkItemInterface;

/**
 * Provides the transcript fields of media items.
 *
 * Implements TranscriptFieldInterface by reading 'field_c_m_transcript' and
 * 'field_c_m_transcript_link'.
 *
 * @generated bundle_class_generator
 */
trait TranscriptFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_m_transcript')]
  public function getTranscript(): ?string {
    return $this->getFieldString('field_c_m_transcript');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_m_transcript')]
  public function setTranscript(?string $value, ?string $format = NULL): static {
    $this->set('field_c_m_transcript', $value === NULL ? NULL : ['value' => $value, 'format' => $format]);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_m_transcript_link')]
  public function getTranscriptLink(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_m_transcript_link')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_m_transcript_link')]
  public function setTranscriptLink(string $uri, string $title = ''): static {
    $this->set('field_c_m_transcript_link', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
