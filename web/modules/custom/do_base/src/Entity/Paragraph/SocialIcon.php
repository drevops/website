<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Social icon' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class SocialIcon extends AbstractParagraph {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_social_icon';

}
