<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\paragraphs\ParagraphInterface as UpstreamParagraphInterface;

/**
 * Provides the {@see PanelsFieldInterface} methods.
 */
trait PanelsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getPanels(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_panels'), static fn(mixed $entity): bool => $entity instanceof UpstreamParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function setPanels(array $values): static {
    $this->set('field_c_p_panels', array_values($values));

    return $this;
  }

}
