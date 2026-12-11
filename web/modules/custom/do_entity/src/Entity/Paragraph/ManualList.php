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
class ManualList extends CivicthemeManualList {

  /**
   * Gets the list layout.
   *
   * @return string|null
   *   The list layout, or NULL when the field is empty.
   */
  public function getListLayout(): ?string {
    return $this->getFieldString('field_p_list_layout');
  }

  /**
   * Sets the list layout.
   *
   * @param string|null $value
   *   The list layout, or NULL to empty the field.
   */
  public function setListLayout(?string $value): static {
    $this->set('field_p_list_layout', $value);

    return $this;
  }

}
