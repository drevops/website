<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines the banner content fields of content items.
 *
 * @generated bundle_class_generator
 */
interface BannerContentFieldInterface {

  /**
   * Gets the 'Banner title' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getBannerTitle(): ?string;

  /**
   * Sets the 'Banner title' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setBannerTitle(?string $value): static;

  /**
   * Checks the 'Hide breadcrumb' setting.
   *
   * @return bool
   *   TRUE when the setting is on, FALSE when it is off or empty.
   */
  public function getBannerHideBreadcrumb(): bool;

  /**
   * Sets the 'Hide breadcrumb' setting.
   *
   * @param bool $value
   *   TRUE to turn the setting on.
   */
  public function setBannerHideBreadcrumb(bool $value): static;

  /**
   * Gets the entities 'Banner components' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getBannerComponents(): array;

  /**
   * Sets the entities 'Banner components' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setBannerComponents(array $values): static;

  /**
   * Gets the entities 'Banner bottom components' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getBannerComponentsBottom(): array;

  /**
   * Sets the entities 'Banner bottom components' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setBannerComponentsBottom(array $values): static;

}
