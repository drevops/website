<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Media;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Video' media type.
 */
#[Bundle(
  entityType: 'media',
  bundle: self::BUNDLE,
)]
class Video extends AbstractMedia {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_video';

}
