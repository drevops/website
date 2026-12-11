<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\block\BlockInterface;

/**
 * Provides the {@see TopFieldInterface} methods.
 */
trait TopFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getTop(): ?BlockInterface {
    $entity = $this->getFieldReferencedEntity('field_c_b_top');

    return $entity instanceof BlockInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setTop(?BlockInterface $value): static {
    $this->set('field_c_b_top', $value);

    return $this;
  }

}
