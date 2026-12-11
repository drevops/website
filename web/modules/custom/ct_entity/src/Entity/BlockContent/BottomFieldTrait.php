<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\block\BlockInterface;

/**
 * Provides the {@see BottomFieldInterface} methods.
 */
trait BottomFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBottom(): ?BlockInterface {
    $entity = $this->getFieldReferencedEntity('field_c_b_bottom');

    return $entity instanceof BlockInterface ? $entity : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setBottom(?BlockInterface $value): static {
    $this->set('field_c_b_bottom', $value);

    return $this;
  }

}
