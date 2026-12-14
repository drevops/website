<?php

declare(strict_types=1);

namespace BcgCore;

/**
 * Stands in for the interface of a core entity class.
 */
interface CoreEntityInterface {

  /**
   * Gets the value of a field.
   */
  public function get(string $field_name): mixed;

}
