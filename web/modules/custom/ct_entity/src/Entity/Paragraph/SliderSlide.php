<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;

/**
 * Bundle class for the 'Slider slide' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class SliderSlide extends AbstractParagraph implements
  ContentFieldInterface,
  DateFieldInterface,
  ImageFieldInterface,
  ImagePositionFieldInterface,
  LinksFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  TopicsFieldInterface {

  use ContentFieldTrait;
  use DateFieldTrait;
  use ImageFieldTrait;
  use ImagePositionFieldTrait;
  use LinksFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_slider_slide';

}
