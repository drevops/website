<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\node\NodeInterface;

/**
 * Defines the reference fields of paragraphs.
 *
 * @generated bundle_class_generator
 */
interface ReferenceFieldInterface {

  /**
   * Gets the entity 'Reference' references.
   *
   * @return \Drupal\node\NodeInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getReference(): ?NodeInterface;

  /**
   * Sets the entity 'Reference' references.
   *
   * @param \Drupal\node\NodeInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setReference(?NodeInterface $value): static;

}
