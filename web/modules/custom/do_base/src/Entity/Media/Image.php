<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Media;

/**
 * Bundle class for the 'Image' media type.
 */
class Image extends AbstractMedia implements ImageFieldInterface {

  use ImageFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_image';

}
