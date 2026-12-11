<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\block\BlockInterface;

/**
 * Defines a content block with 'field_c_b_bottom'.
 */
interface BottomFieldInterface {

  /**
   * Gets the entity 'Bottom block' references.
   *
   * @return \Drupal\block\BlockInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getBottom(): ?BlockInterface;

  /**
   * Sets the entity 'Bottom block' references.
   *
   * @param \Drupal\block\BlockInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setBottom(?BlockInterface $value): static;

}
