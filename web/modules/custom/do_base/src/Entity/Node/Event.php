<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Event' content type.
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Event extends AbstractNode implements ShowTocFieldInterface, ThumbnailFieldInterface, TopicsFieldInterface {

  use ShowTocFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_event';

}
