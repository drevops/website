<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

/**
 * Describes 1 module of generated code and the source it is generated from.
 */
final class Layer {

  /**
   * Reads fields from a config directory.
   */
  public const string SOURCE_DIR = 'dir';

  /**
   * Reads fields from the active site.
   */
  public const string SOURCE_SITE = 'site';

  /**
   * Registers classes for bundles no other class claims.
   */
  public const string REGISTRATION_FILL_IN = 'fill_in';

  /**
   * Registers classes with the core #[Bundle] attribute.
   */
  public const string REGISTRATION_ATTRIBUTE = 'attribute';

  /**
   * Constructs the layer.
   *
   * @param string $module
   *   The module that owns the generated code.
   * @param string $namespace
   *   The root namespace of the generated classes.
   * @param string $source
   *   'dir' or 'site'.
   * @param string|null $sourceDir
   *   The config directory, relative to the Drupal root, when the source is
   *   'dir'.
   * @param string $registration
   *   'fill_in' or 'attribute'.
   * @param array<string, list<string>> $entityTypes
   *   Field name prefixes stripped from method names, keyed by entity type ID.
   * @param list<string> $bundlePrefixes
   *   Bundle name prefixes stripped from class names.
   * @param array<string, \Drupal\bundle_class_generator\Plan\Concept> $concepts
   *   The concepts this layer declares, keyed by name.
   * @param list<string> $manual
   *   Concepts whose interface and traits are written by hand.
   * @param array<string, string> $idGetters
   *   Method name bases of the target ID getters, keyed by field name.
   * @param array<string, string> $methodNames
   *   Method name bases of plain fields that differ from the derived name,
   *   keyed by field name.
   * @param array<string, list<string>> $traits
   *   Hand-written traits, keyed by bundle key such as 'node.project'.
   * @param array<string, string> $classNames
   *   Class names that differ from the derived name, keyed by bundle key.
   * @param list<string> $exclude
   *   Field names, or patterns with '*', that get no accessor.
   */
  public function __construct(
    public readonly string $module,
    public readonly string $namespace,
    public readonly string $source,
    public readonly ?string $sourceDir,
    public readonly string $registration,
    public readonly array $entityTypes,
    public readonly array $bundlePrefixes = [],
    public readonly array $concepts = [],
    public readonly array $manual = [],
    public readonly array $idGetters = [],
    public readonly array $methodNames = [],
    public readonly array $traits = [],
    public readonly array $classNames = [],
    public readonly array $exclude = [],
  ) {}

  /**
   * Checks whether a field is excluded from accessors.
   */
  public function excludes(string $field_name): bool {
    foreach ($this->exclude as $pattern) {
      if (fnmatch($pattern, $field_name)) {
        return TRUE;
      }
    }

    return FALSE;
  }

}
