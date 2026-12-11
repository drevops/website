<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Automated list' paragraph type.
 */
class AutomatedList extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  ListColumnCountFieldInterface,
  ListContentTypeFieldInterface,
  ListFillWidthFieldInterface,
  ListFiltersExpFieldInterface,
  ListItemThemeFieldInterface,
  ListItemViewAsFieldInterface,
  ListLimitFieldInterface,
  ListLimitTypeFieldInterface,
  ListLinkAboveFieldInterface,
  ListLinkBelowFieldInterface,
  ListSiteSectionsFieldInterface,
  ListTopicsFieldInterface,
  ListTypeFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use ListColumnCountFieldTrait;
  use ListContentTypeFieldTrait;
  use ListFillWidthFieldTrait;
  use ListFiltersExpFieldTrait;
  use ListItemThemeFieldTrait;
  use ListItemViewAsFieldTrait;
  use ListLimitFieldTrait;
  use ListLimitTypeFieldTrait;
  use ListLinkAboveFieldTrait;
  use ListLinkBelowFieldTrait;
  use ListSiteSectionsFieldTrait;
  use ListTopicsFieldTrait;
  use ListTypeFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_automated_list';

}
