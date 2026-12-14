<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\taxonomy\TermInterface;

/**
 * Provides the site section fields of content items.
 *
 * Implements SiteSectionFieldInterface by reading 'field_c_n_site_section'.
 */
trait SiteSectionFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSiteSection(): ?TermInterface {
    $entity = $this->getFieldReferencedEntity('field_c_n_site_section');

    return $entity instanceof TermInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setSiteSection(?TermInterface $value): static {
    $this->set('field_c_n_site_section', $value);

    return $this;
  }

}
