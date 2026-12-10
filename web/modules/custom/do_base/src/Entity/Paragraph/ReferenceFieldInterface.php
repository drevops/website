<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\node\NodeInterface;

/**
 * Defines a paragraph with 'field_c_p_reference'.
 */
interface ReferenceFieldInterface {

  /**
   * Gets the referenced content.
   *
   * @return \Drupal\node\NodeInterface|null
   *   The referenced content, or NULL when the field is empty or the entity is
   *   gone.
   */
  public function getReference(): ?NodeInterface;

  /**
   * Sets the referenced content.
   *
   * @param \Drupal\node\NodeInterface|null $value
   *   The referenced content, or NULL to empty the field.
   *
   * @return $this
   */
  public function setReference(?NodeInterface $value): static;

}
