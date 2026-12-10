<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Event card' paragraph type.
 */
class EventCard extends AbstractParagraph implements ImageFieldInterface, SummaryFieldInterface, TitleFieldInterface {

  use ImageFieldTrait;
  use SummaryFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_event_card';

}
