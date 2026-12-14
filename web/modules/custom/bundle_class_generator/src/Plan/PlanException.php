<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

/**
 * Reports every problem found in a plan at once.
 */
final class PlanException extends \RuntimeException {

  /**
   * Constructs the exception.
   *
   * @param list<string> $errors
   *   The problems, each naming what is wrong and how to fix it.
   */
  public function __construct(
    public readonly array $errors,
  ) {
    parent::__construct(implode("\n", $errors));
  }

}
