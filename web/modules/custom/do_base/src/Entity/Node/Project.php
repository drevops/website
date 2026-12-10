<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Project' content type.
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Project extends AbstractNode implements
  BannerBackgroundFieldInterface,
  BannerFeaturedImageFieldInterface,
  BannerTypeFieldInterface,
  ClientFieldInterface,
  DeliveredAtFieldInterface,
  HideTagsFieldInterface,
  LiveUrlFieldInterface,
  OssContributionsFieldInterface,
  ProjectStatusFieldInterface,
  RolesFieldInterface,
  SectorFieldInterface,
  ServicesFieldInterface,
  ShowTocFieldInterface,
  TechnologiesFieldInterface,
  ThumbnailFieldInterface,
  TopicsFieldInterface,
  YearFieldInterface {

  use BannerBackgroundFieldTrait;
  use BannerFeaturedImageFieldTrait;
  use BannerTypeFieldTrait;
  use ClientFieldTrait;
  use DeliveredAtFieldTrait;
  use HideTagsFieldTrait;
  use LiveUrlFieldTrait;
  use OssContributionsFieldTrait;
  use ProjectStatusFieldTrait;
  use RolesFieldTrait;
  use SectorFieldTrait;
  use ServicesFieldTrait;
  use ShowTocFieldTrait;
  use TechnologiesFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;
  use YearFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'project';

}
