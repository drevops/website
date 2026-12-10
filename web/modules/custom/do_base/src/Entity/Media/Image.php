<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Media;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Image' media type.
 */
#[Bundle(
  entityType: 'media',
  bundle: self::BUNDLE,
)]
class Image extends AbstractMedia implements ImageFieldInterface {

  use ImageFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_image';

}
