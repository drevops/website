<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;

/**
 * Bundle class for the 'From library' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class FromLibrary extends AbstractParagraph {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'from_library';

}
