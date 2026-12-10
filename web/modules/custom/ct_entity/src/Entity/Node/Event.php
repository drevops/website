<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

/**
 * Bundle class for the 'Event' content type.
 */
class Event extends AbstractNode implements ShowTocFieldInterface, ThumbnailFieldInterface, TopicsFieldInterface {

  use ShowTocFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_event';

}
