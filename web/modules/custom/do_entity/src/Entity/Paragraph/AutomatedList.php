<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AutomatedList as CivicthemeAutomatedList;

/**
 * Bundle class for the 'Automated list' paragraph type, with the site fields.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class AutomatedList extends CivicthemeAutomatedList implements FeedListInterface, ListTopicsFromPageFieldInterface {

  use FeedDescriptionFieldTrait;
  use FeedSlugFieldTrait;
  use FeedTitleFieldTrait;
  use ListTopicsFromPageFieldTrait;

}
