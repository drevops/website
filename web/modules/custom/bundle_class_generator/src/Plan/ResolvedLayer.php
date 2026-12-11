<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

use Drupal\bundle_class_generator\Registry\FieldRegistry;

/**
 * A layer with its concepts and bundle classes resolved against its source.
 */
final class ResolvedLayer {

  /**
   * Constructs the resolved layer.
   *
   * @param \Drupal\bundle_class_generator\Plan\Layer $layer
   *   The layer.
   * @param \Drupal\bundle_class_generator\Registry\FieldRegistry $registry
   *   The fields of the layer's source.
   * @param array<string, \Drupal\bundle_class_generator\Plan\ResolvedConcept> $concepts
   *   The concepts the layer declares, keyed by name.
   * @param list<\Drupal\bundle_class_generator\Plan\ResolvedBundle> $bundles
   *   The bundle classes the layer generates.
   */
  public function __construct(
    public readonly Layer $layer,
    public readonly FieldRegistry $registry,
    public readonly array $concepts,
    public readonly array $bundles,
  ) {}

}
