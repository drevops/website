<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see HideSidebarFieldInterface} methods.
 */
trait HideSidebarFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getHideSidebar(): bool {
    return $this->getFieldBoolean('field_c_n_hide_sidebar');
  }

  /**
   * {@inheritdoc}
   */
  public function setHideSidebar(bool $value): static {
    $this->set('field_c_n_hide_sidebar', $value);

    return $this;
  }

}
