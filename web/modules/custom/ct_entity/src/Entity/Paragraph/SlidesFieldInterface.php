<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_slides'.
 */
interface SlidesFieldInterface {

  /**
   * Gets the entities 'Slides' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getSlides(): array;

  /**
   * Sets the entities 'Slides' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setSlides(array $values): static;

}
