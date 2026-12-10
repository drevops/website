<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\block_content\Entity\BlockContent;
use Drupal\ct_entity\Entity\BundleGuardTrait;
use Drupal\ct_entity\Entity\FieldTrait;

/**
 * Base class for content block bundle classes.
 */
abstract class AbstractBlockContent extends BlockContent implements BlockContentInterface {

  use BundleGuardTrait;
  use FieldTrait;

  /**
   * The machine name of the bundle the class represents.
   */
  public const ?string BUNDLE = NULL;

}
