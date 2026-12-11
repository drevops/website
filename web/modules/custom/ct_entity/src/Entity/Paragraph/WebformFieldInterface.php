<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\webform\WebformInterface;

/**
 * Defines a paragraph with 'field_c_p_webform'.
 */
interface WebformFieldInterface {

  /**
   * Gets the entity 'Webform' references.
   *
   * @return \Drupal\webform\WebformInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  public function getWebform(): ?WebformInterface;

  /**
   * Sets the entity 'Webform' references.
   *
   * @param \Drupal\webform\WebformInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  public function setWebform(?WebformInterface $value): static;

}
