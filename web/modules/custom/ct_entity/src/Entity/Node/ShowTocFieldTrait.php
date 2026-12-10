<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Provides the {@see ShowTocFieldInterface} methods.
 */
trait ShowTocFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getShowToc(): bool {
    return $this->getFieldBoolean('field_c_n_show_toc');
  }

  /**
   * {@inheritdoc}
   */
  public function setShowToc(bool $value): static {
    $this->set('field_c_n_show_toc', $value);

    return $this;
  }

}
