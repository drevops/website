<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Bundle class for the 'Event' content type.
 */
class Event extends AbstractNode implements
  AttachmentsFieldInterface,
  BodyFieldInterface,
  CustomLastUpdatedFieldInterface,
  DateRangeFieldInterface,
  HideSidebarFieldInterface,
  LocationFieldInterface,
  ShowLastUpdatedFieldInterface,
  ShowTocFieldInterface,
  SiteSectionFieldInterface,
  SummaryFieldInterface,
  ThumbnailFieldInterface,
  TopicsFieldInterface,
  VerticalSpacingFieldInterface {

  use AttachmentsFieldTrait;
  use BodyFieldTrait;
  use CustomLastUpdatedFieldTrait;
  use DateRangeFieldTrait;
  use HideSidebarFieldTrait;
  use LocationFieldTrait;
  use ShowLastUpdatedFieldTrait;
  use ShowTocFieldTrait;
  use SiteSectionFieldTrait;
  use SummaryFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_event';

}
