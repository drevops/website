<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

/**
 * Records how fields group into concepts across 1 or more layers.
 */
final class Plan {

  /**
   * Constructs the plan.
   *
   * @param string $scheme
   *   The ID of the hierarchy scheme that renders the plan.
   * @param list<\Drupal\bundle_class_generator\Plan\Layer> $layers
   *   The layers, from upstream to site.
   */
  public function __construct(
    public readonly string $scheme,
    public readonly array $layers,
  ) {}

  /**
   * Gets a layer by module.
   *
   * @throws \InvalidArgumentException
   *   When the plan has no such layer.
   */
  public function layer(string $module): Layer {
    foreach ($this->layers as $layer) {
      if ($layer->module === $module) {
        return $layer;
      }
    }

    throw new \InvalidArgumentException(sprintf('The plan has no layer for module %s.', $module));
  }

}
