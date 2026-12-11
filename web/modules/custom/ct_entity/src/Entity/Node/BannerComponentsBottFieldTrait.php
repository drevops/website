<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\paragraphs\ParagraphInterface;

/**
 * Provides the {@see BannerComponentsBottFieldInterface} methods.
 */
trait BannerComponentsBottFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerComponentsBott(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_n_banner_components_bott'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerComponentsBott(array $values): static {
    $this->set('field_c_n_banner_components_bott', array_values($values));

    return $this;
  }

}
