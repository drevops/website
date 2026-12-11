<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\ct_entity\Entity\BundleGuardTrait;
use Drupal\ct_entity\Entity\FieldTrait;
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
