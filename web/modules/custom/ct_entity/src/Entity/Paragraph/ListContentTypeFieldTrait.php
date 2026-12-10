<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ListContentTypeFieldInterface} methods.
 */
trait ListContentTypeFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListContentType(): ?string {
    return $this->getFieldString('field_c_p_list_content_type');
  }

  /**
   * {@inheritdoc}
   */
  public function setListContentType(?string $value): static {
    $this->set('field_c_p_list_content_type', $value);

    return $this;
  }

}
