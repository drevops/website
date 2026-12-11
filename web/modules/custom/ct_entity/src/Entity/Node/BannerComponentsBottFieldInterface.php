<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_banner_components_bott'.
 */
interface BannerComponentsBottFieldInterface {

  /**
   * Gets the entities 'Banner bottom components' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getBannerComponentsBott(): array;

  /**
   * Sets the entities 'Banner bottom components' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setBannerComponentsBott(array $values): static;

}
