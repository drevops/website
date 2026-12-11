<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the body fields of content items.
 *
 * Implements BodyFieldInterface by reading 'field_c_n_body'.
 *
 * @generated bundle_class_generator
 */
trait BodyFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_body')]
  public function getBody(): ?string {
    return $this->getFieldString('field_c_n_body');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_body')]
  public function setBody(?string $value, ?string $format = NULL): static {
    $this->set('field_c_n_body', $value === NULL ? NULL : ['value' => $value, 'format' => $format]);

    return $this;
  }

}
