<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Accordion' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class Accordion extends AbstractParagraph {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_accordion';

}
