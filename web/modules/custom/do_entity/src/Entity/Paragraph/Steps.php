<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\BackgroundFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\BackgroundFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ListItemsFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ListItemsFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ThemeFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ThemeFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\VerticalSpacingFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\VerticalSpacingFieldTrait;

/**
 * Bundle class for the 'Steps' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class Steps extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  ListItemsFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use ListItemsFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'steps';

}
