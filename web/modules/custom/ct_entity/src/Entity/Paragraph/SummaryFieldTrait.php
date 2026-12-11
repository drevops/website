<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the summary fields of paragraphs.
 *
 * Implements \Drupal\ct_entity\Entity\SummaryFieldInterface by reading
 * 'field_c_p_summary'.
 *
 * @generated bundle_class_generator
 */
trait SummaryFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_summary')]
  public function getSummaryText(): ?string {
    return $this->getFieldString('field_c_p_summary');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_summary')]
  public function setSummaryText(?string $value): static {
    $this->set('field_c_p_summary', $value);

    return $this;
  }

}
