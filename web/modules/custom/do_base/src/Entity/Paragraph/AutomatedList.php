<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Automated list' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class AutomatedList extends AbstractParagraph implements
  ContentFieldInterface,
  FeedDescriptionFieldInterface,
  FeedSlugFieldInterface,
  FeedTitleFieldInterface,
  ListContentTypeFieldInterface,
  ListSiteSectionsFieldInterface,
  ListTopicsFieldInterface,
  ListTopicsFromPageFieldInterface,
  TitleFieldInterface {

  use ContentFieldTrait;
  use FeedDescriptionFieldTrait;
  use FeedSlugFieldTrait;
  use FeedTitleFieldTrait;
  use ListContentTypeFieldTrait;
  use ListSiteSectionsFieldTrait;
  use ListTopicsFieldTrait;
  use ListTopicsFromPageFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_automated_list';

}
