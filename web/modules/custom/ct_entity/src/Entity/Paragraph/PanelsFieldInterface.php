<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines a paragraph with 'field_c_p_panels'.
 */
interface PanelsFieldInterface {

  /**
   * Gets the entities 'Panels' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getPanels(): array;

  /**
   * Sets the entities 'Panels' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setPanels(array $values): static;

}
