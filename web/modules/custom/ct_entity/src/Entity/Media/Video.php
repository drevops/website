<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Bundle class for the 'Video' media type.
 */
class Video extends AbstractMedia implements MediaTagsFieldInterface, TranscriptFieldInterface, TranscriptLinkFieldInterface, VideoFileFieldInterface {

  use MediaTagsFieldTrait;
  use TranscriptFieldTrait;
  use TranscriptLinkFieldTrait;
  use VideoFileFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_video';

}
