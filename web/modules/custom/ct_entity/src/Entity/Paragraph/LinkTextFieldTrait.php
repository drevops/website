<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see LinkTextFieldInterface} methods.
 */
trait LinkTextFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getLinkText(): ?string {
    return $this->getFieldString('field_c_p_link_text');
  }

  /**
   * {@inheritdoc}
   */
  public function setLinkText(?string $value): static {
    $this->set('field_c_p_link_text', $value);

    return $this;
  }

}
