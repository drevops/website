<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\BlockContent;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Component' block type.
 */
#[Bundle(
  entityType: 'block_content',
  bundle: self::BUNDLE,
)]
class ComponentBlock extends AbstractBlockContent {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_component_block';

}
