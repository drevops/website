<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Bundle class for the 'Mobile Navigation' block type.
 */
class MobileNavigation extends AbstractBlockContent implements
  BottomFieldInterface,
  ThemeFieldInterface,
  TopFieldInterface,
  TriggerTextFieldInterface,
  TriggerThemeFieldInterface {

  use BottomFieldTrait;
  use ThemeFieldTrait;
  use TopFieldTrait;
  use TriggerTextFieldTrait;
  use TriggerThemeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_mobile_navigation';

}
