<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Bundle class for the 'Audio' media type.
 */
class Audio extends AbstractMedia implements AudioFileFieldInterface, MediaTagsFieldInterface {

  use AudioFileFieldTrait;
  use MediaTagsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_audio';

}
