<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\DateRangeFieldInterface;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\paragraphs\ParagraphInterface;

/**
 * Bundle class for the 'Event' content type.
 *
 * @generated bundle_class_generator
 */
class Event extends AbstractNode implements
  BodyFieldInterface,
  DateRangeFieldInterface,
  LastUpdatedFieldInterface,
  PageLayoutFieldInterface,
  SiteSectionFieldInterface,
  SummaryFieldInterface,
  ThumbnailFieldInterface,
  TopicsFieldInterface,
  VerticalSpacingFieldInterface {

  use BodyFieldTrait;
  use DateRangeFieldTrait;
  use LastUpdatedFieldTrait;
  use PageLayoutFieldTrait;
  use SiteSectionFieldTrait;
  use SummaryFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_event';

  /**
   * Gets the entities 'Attachments' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_c_n_attachments')]
  public function getAttachments(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_n_attachments'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * Sets the entities 'Attachments' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_c_n_attachments')]
  public function setAttachments(array $values): static {
    $this->set('field_c_n_attachments', array_values($values));

    return $this;
  }

  /**
   * Gets the entities 'Locations' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_c_n_location')]
  public function getLocation(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_n_location'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * Sets the entities 'Locations' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_c_n_location')]
  public function setLocation(array $values): static {
    $this->set('field_c_n_location', array_values($values));

    return $this;
  }

}
