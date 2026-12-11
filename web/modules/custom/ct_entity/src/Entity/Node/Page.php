<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\ct_entity\Entity\BannerFieldInterface;
use Drupal\ct_entity\Entity\ComponentsFieldInterface;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'Page' content type.
 *
 * @generated bundle_class_generator
 */
class Page extends AbstractNode implements
  BannerContentFieldInterface,
  BannerFieldInterface,
  ComponentsFieldInterface,
  HideTagsFieldInterface,
  LastUpdatedFieldInterface,
  PageLayoutFieldInterface,
  SiteSectionFieldInterface,
  SummaryFieldInterface,
  ThumbnailFieldInterface,
  TopicsFieldInterface,
  VerticalSpacingFieldInterface {

  use BannerFieldTrait;
  use BannerContentFieldTrait;
  use ComponentsFieldTrait;
  use HideTagsFieldTrait;
  use LastUpdatedFieldTrait;
  use PageLayoutFieldTrait;
  use SiteSectionFieldTrait;
  use SummaryFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_page';

}
