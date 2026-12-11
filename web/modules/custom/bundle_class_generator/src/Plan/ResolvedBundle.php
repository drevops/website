<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

use Drupal\bundle_class_generator\Registry\Bundle;

/**
 * A bundle class a layer generates, with what it is made of.
 */
final class ResolvedBundle {

  /**
   * Constructs the resolved bundle.
   *
   * @param string $module
   *   The module of the layer generating the class.
   * @param \Drupal\bundle_class_generator\Registry\Bundle $bundle
   *   The bundle, as the layer's source describes it.
   * @param string $className
   *   The short class name.
   * @param \Drupal\bundle_class_generator\Plan\ResolvedBundle|null $parent
   *   The lower layer's class this class overrides, or NULL when it extends
   *   the base class.
   * @param list<\Drupal\bundle_class_generator\Plan\ResolvedConcept> $concepts
   *   The concepts the class uses, sorted by name.
   * @param list<\Drupal\bundle_class_generator\Plan\Accessor> $plain
   *   The plain accessors, sorted by field name.
   * @param list<string> $traits
   *   Fully qualified hand-written traits.
   */
  public function __construct(
    public readonly string $module,
    public readonly Bundle $bundle,
    public readonly string $className,
    public readonly ?ResolvedBundle $parent,
    public readonly array $concepts,
    public readonly array $plain,
    public readonly array $traits,
  ) {}

}
