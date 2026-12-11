<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Bundle class for the 'Alert' content type.
 */
class Alert extends AbstractNode implements AlertPageVisibilityFieldInterface, AlertTypeFieldInterface, BodyFieldInterface, DateRangeFieldInterface {

  use AlertPageVisibilityFieldTrait;
  use AlertTypeFieldTrait;
  use BodyFieldTrait;
  use DateRangeFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_alert';

}
