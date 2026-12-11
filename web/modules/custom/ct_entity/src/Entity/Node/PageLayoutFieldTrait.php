<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;

/**
 * Provides the page layout fields of content items.
 *
 * Implements PageLayoutFieldInterface by reading 'field_c_n_show_toc' and
 * 'field_c_n_hide_sidebar'.
 *
 * @generated bundle_class_generator
 */
trait PageLayoutFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_show_toc')]
  public function getShowToc(): bool {
    return $this->getFieldBoolean('field_c_n_show_toc');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_show_toc')]
  public function setShowToc(bool $value): static {
    $this->set('field_c_n_show_toc', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_hide_sidebar')]
  public function getHideSidebar(): bool {
    return $this->getFieldBoolean('field_c_n_hide_sidebar');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_hide_sidebar')]
  public function setHideSidebar(bool $value): static {
    $this->set('field_c_n_hide_sidebar', $value);

    return $this;
  }

}
