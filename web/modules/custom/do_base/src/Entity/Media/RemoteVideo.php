<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Media;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Remote video' media type.
 */
#[Bundle(
  entityType: 'media',
  bundle: self::BUNDLE,
)]
class RemoteVideo extends AbstractMedia {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_remote_video';

}
