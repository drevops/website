<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Defines a node with 'field_c_n_banner_components'.
 */
interface BannerComponentsFieldInterface {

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

}
