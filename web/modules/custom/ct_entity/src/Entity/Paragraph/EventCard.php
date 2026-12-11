<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Event card' paragraph type.
 */
class EventCard extends AbstractParagraph implements
  DateRangeFieldInterface,
  ImageFieldInterface,
  LinkFieldInterface,
  LocationFieldInterface,
  SummaryFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  TopicsFieldInterface {

  use DateRangeFieldTrait;
  use ImageFieldTrait;
  use LinkFieldTrait;
  use LocationFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_event_card';

}
