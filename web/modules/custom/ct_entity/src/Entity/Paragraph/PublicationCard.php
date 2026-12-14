<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\media\MediaInterface;

/**
 * Bundle class for the 'Publication card' paragraphs type.
 */
class PublicationCard extends AbstractParagraph implements ImageFieldInterface, SummaryFieldInterface, ThemeFieldInterface, TitleFieldInterface {

  use ImageFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_publication_card';

  /**
   * Gets the entities 'Document' references.
   *
   * @return \Drupal\media\MediaInterface[]
   *   The entities, keyed by field delta.
   */
  public function getDocument(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_document'), static fn(mixed $entity): bool => $entity instanceof MediaInterface);
  }

  /**
   * Sets the entities 'Document' references.
   *
   * @param \Drupal\media\MediaInterface[] $values
   *   The entities.
   */
  public function setDocument(array $values): static {
    $this->set('field_c_p_document', array_values($values));

    return $this;
  }

}
