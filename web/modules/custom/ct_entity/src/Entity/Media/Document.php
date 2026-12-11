<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

/**
 * Bundle class for the 'Document' media type.
 */
class Document extends AbstractMedia implements DocumentFieldInterface, MediaTagsFieldInterface {

  use DocumentFieldTrait;
  use MediaTagsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_document';

}
