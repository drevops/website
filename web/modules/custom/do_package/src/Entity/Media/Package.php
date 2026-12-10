<?php

declare(strict_types=1);

namespace Drupal\do_package\Entity\Media;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\do_base\Entity\Media\AbstractMedia;

/**
 * Bundle class for the 'Package' media type.
 */
#[Bundle(
  entityType: 'media',
  bundle: self::BUNDLE,
)]
class Package extends AbstractMedia {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'package';

}
