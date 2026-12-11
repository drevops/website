<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines the expand fields of paragraphs.
 *
 * @generated bundle_class_generator
 */
interface ExpandFieldInterface {

  /**
   * Checks the 'Expand all' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getExpand(): bool;

  /**
   * Sets the 'Expand all' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setExpand(bool $value): static;

}
