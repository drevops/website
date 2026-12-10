<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Page' content type.
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Page extends AbstractNode implements
  BannerBackgroundFieldInterface,
  BannerFeaturedImageFieldInterface,
  BannerTypeFieldInterface,
  HideTagsFieldInterface,
  ShowTocFieldInterface,
  ThumbnailFieldInterface,
  TopicsFieldInterface {

  use BannerBackgroundFieldTrait;
  use BannerFeaturedImageFieldTrait;
  use BannerTypeFieldTrait;
  use HideTagsFieldTrait;
  use ShowTocFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_page';

}
