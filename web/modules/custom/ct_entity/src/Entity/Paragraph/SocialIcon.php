<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\LinkFieldInterface;

/**
 * Bundle class for the 'Social icon' paragraphs type.
 */
class SocialIcon extends AbstractParagraph implements IconFieldInterface, LinkFieldInterface {

  use IconFieldTrait;
  use LinkFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_social_icon';

}
