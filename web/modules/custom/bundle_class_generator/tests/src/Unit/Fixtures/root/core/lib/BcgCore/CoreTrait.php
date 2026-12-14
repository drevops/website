<?php

declare(strict_types=1);

namespace BcgCore;

/**
 * Stands in for a trait of a core entity class.
 */
trait CoreTrait {

  /**
   * Gets the label.
   */
  public function label(): ?string {
    $label = $this->get('field_core_label');

    return is_string($label) ? $label : NULL;
  }

}
