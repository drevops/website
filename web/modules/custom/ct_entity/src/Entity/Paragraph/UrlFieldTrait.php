<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see UrlFieldInterface} methods.
 */
trait UrlFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getUrl(): ?string {
    return $this->getFieldString('field_c_p_url');
  }

  /**
   * {@inheritdoc}
   */
  public function setUrl(?string $value): static {
    $this->set('field_c_p_url', $value);

    return $this;
  }

}
