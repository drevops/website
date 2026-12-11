<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the title fields of paragraphs.
 *
 * Implements TitleFieldInterface by reading 'field_c_p_title'.
 *
 * @generated bundle_class_generator
 */
trait TitleFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_title')]
  public function getTitle(): ?string {
    return $this->getFieldString('field_c_p_title');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_title')]
  public function setTitle(?string $value): static {
    $this->set('field_c_p_title', $value);

    return $this;
  }

}
