<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Bundle class for the 'Image' media type.
 */
class Image extends AbstractMedia implements CaptionFieldInterface, ImageFieldInterface, MediaTagsFieldInterface {

  use CaptionFieldTrait;
  use ImageFieldTrait;
  use MediaTagsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_image';

}
