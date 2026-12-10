<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Base class for the CivicTheme page and content types cloned from it.
 *
 * A clone of 'civictheme_page' carries the same banner, thumbnail, topics, tag
 * and table of contents fields, so it extends this class rather than Page.
 */
abstract class AbstractPage extends AbstractNode implements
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

}
