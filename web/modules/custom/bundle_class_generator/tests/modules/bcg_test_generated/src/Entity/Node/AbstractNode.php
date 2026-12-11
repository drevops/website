<?php

declare(strict_types=1);

namespace Drupal\bcg_test_generated\Entity\Node;

use Drupal\bcg_test_generated\Entity\BundleGuardTrait;
use Drupal\bcg_test_generated\Entity\FieldTrait;
use Drupal\node\Entity\Node;

/**
 * Base class for content item bundle classes.
 */
abstract class AbstractNode extends Node implements NodeInterface {

  use BundleGuardTrait;
  use FieldTrait;

  /**
   * The machine name of the bundle the class represents.
   */
  public const ?string BUNDLE = NULL;

}
