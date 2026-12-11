<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'Manual list' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class ManualList extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  ListDisplayFieldInterface,
  ListItemsFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use ListDisplayFieldTrait;
  use ListItemsFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_manual_list';

}
