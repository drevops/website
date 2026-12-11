<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_mixed\Entity\Node;

use BcgCore\CoreEntity;
use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Article' content type, registered by attribute.
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Article extends CoreEntity {

  /**
   * {@inheritdoc}
   */
  public const ?string BUNDLE = 'fx_article';

}
