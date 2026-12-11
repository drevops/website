<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the content fields of paragraphs.
 *
 * Implements ContentFieldInterface by reading 'field_c_p_content'.
 *
 * @generated bundle_class_generator
 */
trait ContentFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_content')]
  public function getContent(): ?string {
    return $this->getFieldString('field_c_p_content');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_content')]
  public function setContent(?string $value, ?string $format = NULL): static {
    $this->set('field_c_p_content', $value === NULL ? NULL : ['value' => $value, 'format' => $format]);

    return $this;
  }

}
