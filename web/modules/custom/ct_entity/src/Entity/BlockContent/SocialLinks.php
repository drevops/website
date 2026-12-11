<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

/**
 * Bundle class for the 'Social Links' block type.
 */
class SocialLinks extends AbstractBlockContent implements SocialIconsFieldInterface, ThemeFieldInterface, WithBorderFieldInterface {

  use SocialIconsFieldTrait;
  use ThemeFieldTrait;
  use WithBorderFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_social_links';

}
