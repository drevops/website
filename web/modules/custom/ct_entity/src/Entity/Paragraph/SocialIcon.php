<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Social icon' paragraph type.
 */
class SocialIcon extends AbstractParagraph implements IconFieldInterface, LinkFieldInterface {

  use IconFieldTrait;
  use LinkFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_social_icon';

}
