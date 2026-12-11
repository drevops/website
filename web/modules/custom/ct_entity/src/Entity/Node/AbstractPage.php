<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Base class for the CivicTheme page and content types cloned from it.
 *
 * A clone of 'civictheme_page' carries the same fields, so it extends this
 * class rather than Page.
 */
abstract class AbstractPage extends AbstractNode implements
  BannerBackgroundFieldInterface,
  BannerBlendModeFieldInterface,
  BannerComponentsFieldInterface,
  BannerComponentsBottFieldInterface,
  BannerFeaturedImageFieldInterface,
  BannerHideBreadcrumbFieldInterface,
  BannerThemeFieldInterface,
  BannerTitleFieldInterface,
  BannerTypeFieldInterface,
  ComponentsFieldInterface,
  CustomLastUpdatedFieldInterface,
  HideSidebarFieldInterface,
  HideTagsFieldInterface,
  ShowLastUpdatedFieldInterface,
  ShowTocFieldInterface,
  SiteSectionFieldInterface,
  SummaryFieldInterface,
  ThumbnailFieldInterface,
  TopicsFieldInterface,
  VerticalSpacingFieldInterface {

  use BannerBackgroundFieldTrait;
  use BannerBlendModeFieldTrait;
  use BannerComponentsFieldTrait;
  use BannerComponentsBottFieldTrait;
  use BannerFeaturedImageFieldTrait;
  use BannerHideBreadcrumbFieldTrait;
  use BannerThemeFieldTrait;
  use BannerTitleFieldTrait;
  use BannerTypeFieldTrait;
  use ComponentsFieldTrait;
  use CustomLastUpdatedFieldTrait;
  use HideSidebarFieldTrait;
  use HideTagsFieldTrait;
  use ShowLastUpdatedFieldTrait;
  use ShowTocFieldTrait;
  use SiteSectionFieldTrait;
  use SummaryFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;
  use VerticalSpacingFieldTrait;

}
