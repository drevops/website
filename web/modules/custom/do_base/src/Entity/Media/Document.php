<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Media;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Document' media type.
 */
#[Bundle(
  entityType: 'media',
  bundle: self::BUNDLE,
)]
class Document extends AbstractMedia {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_document';

}
