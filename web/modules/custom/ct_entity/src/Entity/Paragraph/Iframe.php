<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'iFrame' paragraph type.
 */
class Iframe extends AbstractParagraph implements
  BackgroundFieldInterface,
  HeightFieldInterface,
  ThemeFieldInterface,
  UrlFieldInterface,
  VerticalSpacingFieldInterface,
  WidthFieldInterface {

  use BackgroundFieldTrait;
  use HeightFieldTrait;
  use ThemeFieldTrait;
  use UrlFieldTrait;
  use VerticalSpacingFieldTrait;
  use WidthFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_iframe';

}
