<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Campaign' paragraph type.
 */
class Campaign extends AbstractParagraph implements
  ContentFieldInterface,
  DateFieldInterface,
  ImageFieldInterface,
  ImagePositionFieldInterface,
  LinksFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  TopicsFieldInterface,
  VerticalSpacingFieldInterface {

  use ContentFieldTrait;
  use DateFieldTrait;
  use ImageFieldTrait;
  use ImagePositionFieldTrait;
  use LinksFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use TopicsFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_campaign';

}
