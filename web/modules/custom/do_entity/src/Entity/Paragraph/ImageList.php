<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\BackgroundFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\BackgroundFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ContentFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\ImageFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\ThemeFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\VerticalSpacingFieldTrait;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'Image list' paragraphs type.
 *
 * @generated bundle_class_generator
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class ImageList extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  ImageFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use ImageFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'image_list';

}
