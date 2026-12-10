<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\BlockContent;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Banner' block type.
 */
#[Bundle(
  entityType: 'block_content',
  bundle: self::BUNDLE,
)]
class Banner extends AbstractBlockContent implements BackgroundImageFieldInterface, BannerTypeFieldInterface, FeaturedImageFieldInterface {

  use BackgroundImageFieldTrait;
  use BannerTypeFieldTrait;
  use FeaturedImageFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_banner';

}
