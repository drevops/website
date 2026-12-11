<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\paragraphs\ParagraphInterface as UpstreamParagraphInterface;

/**
 * Provides the {@see SlidesFieldInterface} methods.
 */
trait SlidesFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getSlides(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_slides'), static fn(mixed $entity): bool => $entity instanceof UpstreamParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setSlides(array $values): static {
    $this->set('field_c_p_slides', array_values($values));

    return $this;
  }

}
