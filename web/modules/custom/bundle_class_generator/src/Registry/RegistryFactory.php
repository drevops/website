<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Registry;

use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\Plan;

/**
 * Builds the field registry each layer of a plan reads from.
 */
final readonly class RegistryFactory {

  public function __construct(
    protected EntityTypeResolverInterface $entityTypeResolver,
    protected FieldSourceInterface $fieldSource,
    protected string $root,
  ) {}

  /**
   * Creates the source of a config directory.
   *
   * @param string $directory
   *   The directory, absolute or relative to the Drupal root.
   */
  public function directorySource(string $directory): FieldSourceInterface {
    return new ConfigDirectoryFieldSource(str_starts_with($directory, '/') || str_contains($directory, '://') ? $directory : $this->root . '/' . $directory, $this->entityTypeResolver);
  }

  /**
   * Creates the source of the active site.
   */
  public function siteSource(): FieldSourceInterface {
    return $this->fieldSource;
  }

  /**
   * Reads the registry of every layer of a plan.
   *
   * @return array<string, \Drupal\bundle_class_generator\Registry\FieldRegistry>
   *   The registries, keyed by module.
   *
   * @throws \RuntimeException
   *   When a source cannot be read.
   * @throws \InvalidArgumentException
   *   When a layer names an entity type that does not exist.
   */
  public function forPlan(Plan $plan): array {
    $registries = [];

    foreach ($plan->layers as $layer) {
      $source = $layer->source === Layer::SOURCE_DIR ? $this->directorySource((string) $layer->sourceDir) : $this->fieldSource;
      $registries[$layer->module] = $source->read(array_keys($layer->entityTypes));
    }

    return $registries;
  }

}
