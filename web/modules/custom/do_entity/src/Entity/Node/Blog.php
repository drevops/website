<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\BannerFieldInterface;
use Drupal\ct_entity\Entity\ComponentsFieldInterface;
use Drupal\ct_entity\Entity\Node\AbstractNode;
use Drupal\ct_entity\Entity\Node\BannerContentFieldInterface;
use Drupal\ct_entity\Entity\Node\BannerContentFieldTrait;
use Drupal\ct_entity\Entity\Node\BannerFieldTrait;
use Drupal\ct_entity\Entity\Node\ComponentsFieldTrait;
use Drupal\ct_entity\Entity\Node\HideTagsFieldInterface;
use Drupal\ct_entity\Entity\Node\HideTagsFieldTrait;
use Drupal\ct_entity\Entity\Node\LastUpdatedFieldInterface;
use Drupal\ct_entity\Entity\Node\LastUpdatedFieldTrait;
use Drupal\ct_entity\Entity\Node\PageLayoutFieldInterface;
use Drupal\ct_entity\Entity\Node\PageLayoutFieldTrait;
use Drupal\ct_entity\Entity\Node\SiteSectionFieldInterface;
use Drupal\ct_entity\Entity\Node\SiteSectionFieldTrait;
use Drupal\ct_entity\Entity\Node\SummaryFieldTrait;
use Drupal\ct_entity\Entity\Node\ThumbnailFieldInterface;
use Drupal\ct_entity\Entity\Node\ThumbnailFieldTrait;
use Drupal\ct_entity\Entity\Node\TopicsFieldTrait;
use Drupal\ct_entity\Entity\Node\VerticalSpacingFieldTrait;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;

/**
 * Bundle class for the 'Blog post' content type.
 *
 * @generated bundle_class_generator
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Blog extends AbstractNode implements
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
  public const string BUNDLE = 'blog';

}
