<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\BlockContent;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Basic block' block type.
 */
#[Bundle(
  entityType: 'block_content',
  bundle: self::BUNDLE,
)]
class Basic extends AbstractBlockContent {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'basic';

}
