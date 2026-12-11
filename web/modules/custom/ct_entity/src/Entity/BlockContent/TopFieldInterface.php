<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\block\BlockInterface;

/**
 * Defines a content block with 'field_c_b_top'.
 */
interface TopFieldInterface {

  /**
   * Gets the entity 'Top block' references.
   *
   * @return \Drupal\block\BlockInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getTop(): ?BlockInterface;

  /**
   * Sets the entity 'Top block' references.
   *
   * @param \Drupal\block\BlockInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setTop(?BlockInterface $value): static;

}
