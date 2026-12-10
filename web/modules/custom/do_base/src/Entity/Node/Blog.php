<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Bundle class for the 'Blog post' content type.
 */
class Blog extends AbstractNode implements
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
  public const string BUNDLE = 'blog';

}
