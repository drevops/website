<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\paragraphs\ParagraphInterface;

/**
 * Provides the {@see BannerComponentsFieldInterface} methods.
 */
trait BannerComponentsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getBannerComponents(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_n_banner_components'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setBannerComponents(array $values): static {
    $this->set('field_c_n_banner_components', array_values($values));

    return $this;
  }

}
