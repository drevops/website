<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Bundle class for the 'Icon' media type.
 */
class Icon extends AbstractMedia implements IconFieldInterface, MediaTagsFieldInterface {

  use IconFieldTrait;
  use MediaTagsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_icon';

}
