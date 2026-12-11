<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\taxonomy\TermInterface;

/**
 * Provides the site section fields of content items.
 *
 * Implements SiteSectionFieldInterface by reading 'field_c_n_site_section'.
 *
 * @generated bundle_class_generator
 */
trait SiteSectionFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_site_section')]
  public function getSiteSection(): ?TermInterface {
    $entity = $this->getFieldReferencedEntity('field_c_n_site_section');

    return $entity instanceof TermInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_site_section')]
  public function setSiteSection(?TermInterface $value): static {
    $this->set('field_c_n_site_section', $value);

    return $this;
  }

}
