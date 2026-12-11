<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines the page layout fields of content items.
 *
 * @generated bundle_class_generator
 */
interface PageLayoutFieldInterface {

  /**
   * Checks the 'Show Table of Contents' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getShowToc(): bool;

  /**
   * Sets the 'Show Table of Contents' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setShowToc(bool $value): static;

  /**
   * Checks the 'Hide sidebar' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getHideSidebar(): bool;

  /**
   * Sets the 'Hide sidebar' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setHideSidebar(bool $value): static;

}
