<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

/**
 * Describes an entity type the way generated code refers to it.
 */
final class EntityTypeInfo {

  /**
   * Constructs the description.
   *
   * @param string $id
   *   The entity type ID, such as 'node'.
   * @param string $namespace
   *   The sub-namespace of its classes, such as 'Node'.
   * @param class-string $coreClass
   *   The class core loads when no bundle class applies.
   * @param string $label
   *   The lowercase singular label, such as 'content item'.
   * @param string $bundleLabel
   *   The lowercase label of its bundles, such as 'content type'.
   * @param string $bundleConfigPrefix
   *   The config prefix of its bundle definitions, such as 'node.type'.
   * @param class-string $coreInterface
   *   The interface of the core class, such as \Drupal\node\NodeInterface.
   */
  public function __construct(
    public readonly string $id,
    public readonly string $namespace,
    public readonly string $coreClass,
    public readonly string $label,
    public readonly string $bundleLabel,
    public readonly string $bundleConfigPrefix,
    public readonly string $coreInterface,
  ) {}

}
