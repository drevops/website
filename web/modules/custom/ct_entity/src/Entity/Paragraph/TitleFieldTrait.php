<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see TitleFieldInterface} methods.
 */
trait TitleFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTitle(): ?string {
    return $this->getFieldString('field_c_p_title');
  }

  /**
   * {@inheritdoc}
   */
  public function setTitle(?string $value): static {
    $this->set('field_c_p_title', $value);

    return $this;
  }

}
