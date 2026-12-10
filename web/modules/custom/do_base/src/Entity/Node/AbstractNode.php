<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\do_base\Entity\BundleGuardTrait;
use Drupal\do_base\Entity\FieldTrait;
use Drupal\node\Entity\Node;

/**
 * Base class for node bundle classes.
 */
abstract class AbstractNode extends Node implements NodeInterface {

  use BundleGuardTrait;
  use FieldTrait;

  /**
   * The machine name of the bundle the class represents.
   */
  public const ?string BUNDLE = NULL;

}
