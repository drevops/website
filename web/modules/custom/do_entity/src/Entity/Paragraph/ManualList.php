<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\ManualList as CtEntityManualList;

/**
 * Bundle class for the 'Manual list' paragraphs type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class ManualList extends CtEntityManualList {

  /**
   * Gets the 'Layout' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getListLayout(): ?string {
    return $this->getFieldString('field_p_list_layout');
  }

  /**
   * Sets the 'Layout' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setListLayout(?string $value): static {
    $this->set('field_p_list_layout', $value);

    return $this;
  }

}
