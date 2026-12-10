<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Node\AbstractPage;

/**
 * Bundle class for the 'Blog post' content type.
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Blog extends AbstractPage {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'blog';

}
