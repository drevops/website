<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Defines the list display fields of paragraphs.
 *
 * @generated bundle_class_generator
 */
interface ListDisplayFieldInterface {

  /**
   * Gets the 'Column count' value.
   *
   * @return int|null
   *   The value, or NULL when the field is empty.
   */
  public function getListColumnCount(): ?int;

  /**
   * Sets the 'Column count' value.
   *
   * @param int|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListColumnCount(?int $value): static;

  /**
   * Checks the 'Fill width in the last row' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getListFillWidth(): bool;

  /**
   * Sets the 'Fill width in the last row' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setListFillWidth(bool $value): static;

  /**
   * Gets the 'Link above' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getListLinkAbove(): ?LinkItemInterface;

  /**
   * Sets the 'Link above' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setListLinkAbove(string $uri, string $title = ''): static;

  /**
   * Gets the 'Link below' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getListLinkBelow(): ?LinkItemInterface;

  /**
   * Sets the 'Link below' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setListLinkBelow(string $uri, string $title = ''): static;

}
