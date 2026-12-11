<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\BlockContent;

use Drupal\ct_entity\Entity\ComponentsFieldInterface;

/**
 * Bundle class for the 'Component' block type.
 *
 * @generated bundle_class_generator
 */
class ComponentBlock extends AbstractBlockContent implements ComponentsFieldInterface {

  use ComponentsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_component_block';

}
