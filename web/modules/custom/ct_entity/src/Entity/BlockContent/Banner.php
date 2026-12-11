<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Bundle class for the 'Banner' block type.
 */
class Banner extends AbstractBlockContent implements
  BackgroundImageFieldInterface,
  BannerBlendModeFieldInterface,
  BannerTypeFieldInterface,
  FeaturedImageFieldInterface,
  ThemeFieldInterface {

  use BackgroundImageFieldTrait;
  use BannerBlendModeFieldTrait;
  use BannerTypeFieldTrait;
  use FeaturedImageFieldTrait;
  use ThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_banner';

}
