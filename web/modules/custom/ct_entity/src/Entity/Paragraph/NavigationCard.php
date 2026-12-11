<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Navigation card' paragraph type.
 */
class NavigationCard extends AbstractParagraph implements
  ImageFieldInterface,
  LinkFieldInterface,
  ShowImageAsIconFieldInterface,
  SummaryFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface {

  use ImageFieldTrait;
  use LinkFieldTrait;
  use ShowImageAsIconFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_navigation_card';

}
