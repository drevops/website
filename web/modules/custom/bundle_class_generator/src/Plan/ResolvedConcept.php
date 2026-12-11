<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

/**
 * A concept with the field behind each of its methods.
 */
final class ResolvedConcept {

  /**
   * Constructs the resolved concept.
   *
   * @param \Drupal\bundle_class_generator\Plan\Concept $concept
   *   The concept.
   * @param string $module
   *   The module of the layer declaring it.
   * @param bool $manual
   *   Whether its interface and traits are written by hand.
   * @param array<string, list<\Drupal\bundle_class_generator\Plan\Accessor>> $accessors
   *   The accessors in method order, keyed by entity type ID.
   */
  public function __construct(
    public readonly Concept $concept,
    public readonly string $module,
    public readonly bool $manual,
    public readonly array $accessors,
  ) {}

}
