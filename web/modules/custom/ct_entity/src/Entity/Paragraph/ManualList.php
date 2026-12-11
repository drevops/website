<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Manual list' paragraph type.
 */
class ManualList extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  ListColumnCountFieldInterface,
  ListFillWidthFieldInterface,
  ListItemsFieldInterface,
  ListLinkAboveFieldInterface,
  ListLinkBelowFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use ListColumnCountFieldTrait;
  use ListFillWidthFieldTrait;
  use ListItemsFieldTrait;
  use ListLinkAboveFieldTrait;
  use ListLinkBelowFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_manual_list';

}
