<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Defines the background fields of paragraphs.
 *
 * @generated bundle_class_generator
 */
interface BackgroundFieldInterface {

  /**
   * Checks the 'Background' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getBackground(): bool;

  /**
   * Sets the 'Background' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setBackground(bool $value): static;

}
