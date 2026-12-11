<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\media\MediaInterface;

/**
 * Defines a paragraph with 'field_c_p_icon'.
 */
interface IconFieldInterface {

  /**
   * Gets the entity 'Icon' references.
   *
   * @return \Drupal\media\MediaInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getIcon(): ?MediaInterface;

  /**
   * Sets the entity 'Icon' references.
   *
   * @param \Drupal\media\MediaInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setIcon(?MediaInterface $value): static;

}
