<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the content fields of paragraphs.
 *
 * Implements ContentFieldInterface by reading 'field_c_p_content'.
 */
trait ContentFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getContent(): ?string {
    return $this->getFieldString('field_c_p_content');
  }

  /**
   * {@inheritdoc}
   */
  public function setContent(?string $value, ?string $format = NULL): static {
    $this->set('field_c_p_content', $value === NULL ? NULL : ['value' => $value, 'format' => $format]);

    return $this;
  }

}
