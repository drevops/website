<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\ct_entity\Entity\BannerFieldInterface;
use Drupal\ct_entity\Entity\ThemeFieldInterface;

/**
 * Bundle class for the 'Banner' block type.
 *
 * @generated bundle_class_generator
 */
class Banner extends AbstractBlockContent implements BannerFieldInterface, ThemeFieldInterface {

  use BannerFieldTrait;
  use ThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_banner';

}
