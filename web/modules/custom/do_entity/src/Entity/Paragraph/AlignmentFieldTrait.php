<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

/**
 * Provides the {@see AlignmentFieldInterface} methods.
 */
trait AlignmentFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getAlignment(): ?string {
    return $this->getFieldString('field_p_alignment');
  }

  /**
   * {@inheritdoc}
   */
  public function setAlignment(?string $value): static {
    $this->set('field_p_alignment', $value);

    return $this;
  }

}
