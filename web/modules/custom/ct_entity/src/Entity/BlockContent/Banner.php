<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Bundle class for the 'Banner' block type.
 */
class Banner extends AbstractBlockContent implements BackgroundImageFieldInterface, BannerTypeFieldInterface, FeaturedImageFieldInterface {

  use BackgroundImageFieldTrait;
  use BannerTypeFieldTrait;
  use FeaturedImageFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_banner';

}
