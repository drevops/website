<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_upstream\Entity\Node;

use BcgCore\CoreEntity;

/**
 * Base class for content item bundle classes.
 */
abstract class AbstractNode extends CoreEntity implements NodeInterface {

  /**
   * The machine name of the bundle the class represents.
   */
  public const ?string BUNDLE = NULL;

}
