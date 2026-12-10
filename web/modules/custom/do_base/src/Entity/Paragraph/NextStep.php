<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Next step' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class NextStep extends AbstractParagraph implements ContentFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_next_step';

}
