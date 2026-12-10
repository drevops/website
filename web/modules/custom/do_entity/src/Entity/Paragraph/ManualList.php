<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\ManualList as CivicthemeManualList;

/**
 * Bundle class for the 'Manual list' paragraph type, with the site fields.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class ManualList extends CivicthemeManualList implements ListLayoutFieldInterface {

  use ListLayoutFieldTrait;

}
