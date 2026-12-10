<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

use Drupal\taxonomy\TermInterface;

/**
 * Provides the {@see SectorFieldInterface} methods.
 */
trait SectorFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSector(): ?TermInterface {
    $entity = $this->getFieldReferencedEntity('field_do_n_sector');

    return $entity instanceof TermInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setSector(?TermInterface $value): static {
    $this->set('field_do_n_sector', $value);

    return $this;
  }

}
