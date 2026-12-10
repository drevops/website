<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Media;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Icon' media type.
 */
#[Bundle(
  entityType: 'media',
  bundle: self::BUNDLE,
)]
class Icon extends AbstractMedia {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_icon';

}
