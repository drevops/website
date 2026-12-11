<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Bundle class for the 'Remote video' media type.
 */
class RemoteVideo extends AbstractMedia implements MediaTagsFieldInterface, OembedVideoFieldInterface, TranscriptFieldInterface, TranscriptLinkFieldInterface {

  use MediaTagsFieldTrait;
  use OembedVideoFieldTrait;
  use TranscriptFieldTrait;
  use TranscriptLinkFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_remote_video';

}
