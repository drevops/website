<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

/**
 * Defines the components fields of content items and content blocks.
 *
 * @generated bundle_class_generator
 */
interface ComponentsFieldInterface {

  /**
   * Gets the entities 'Components' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getComponents(): array;

  /**
   * Sets the entities 'Components' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setComponents(array $values): static;

}
