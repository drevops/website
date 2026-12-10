<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Bundle class for the 'Event reference card' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class EventCardRef extends AbstractParagraph implements ReferenceFieldInterface {

  use ReferenceFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_event_card_ref';

}
