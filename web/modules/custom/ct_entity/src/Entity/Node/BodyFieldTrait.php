<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the body fields of content items.
 *
 * Implements BodyFieldInterface by reading 'field_c_n_body'.
 */
trait BodyFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBody(): ?string {
    return $this->getFieldString('field_c_n_body');
  }

  /**
   * {@inheritdoc}
   */
  public function setBody(?string $value, ?string $format = NULL): static {
    $this->set('field_c_n_body', $value === NULL ? NULL : ['value' => $value, 'format' => $format]);

    return $this;
  }

}
