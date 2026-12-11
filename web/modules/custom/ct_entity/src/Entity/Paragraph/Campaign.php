<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'Campaign' paragraphs type.
 *
 * @generated bundle_class_generator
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
