<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Alert' content type.
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Alert extends AbstractNode {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_alert';

}
