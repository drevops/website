<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\taxonomy\TermInterface;

/**
 * Provides the {@see ListSiteSectionsFieldInterface} methods.
 */
trait ListSiteSectionsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListSiteSections(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_list_site_sections'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * {@inheritdoc}
   */
  public function getListSiteSectionIds(): array {
    return $this->getFieldTargetIds('field_c_p_list_site_sections');
  }

  /**
   * {@inheritdoc}
   */
  public function setListSiteSections(array $values): static {
    $this->set('field_c_p_list_site_sections', array_values($values));

    return $this;
  }

}
