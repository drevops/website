<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\BlockContent;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\BlockContent\AbstractBlockContent;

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
