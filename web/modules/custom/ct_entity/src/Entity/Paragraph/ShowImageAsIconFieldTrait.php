<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Provides the {@see ShowImageAsIconFieldInterface} methods.
 */
trait ShowImageAsIconFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getShowImageAsIcon(): bool {
    return $this->getFieldBoolean('field_c_p_show_image_as_icon');
  }

  /**
   * {@inheritdoc}
   */
  public function setShowImageAsIcon(bool $value): static {
    $this->set('field_c_p_show_image_as_icon', $value);

    return $this;
  }

}
