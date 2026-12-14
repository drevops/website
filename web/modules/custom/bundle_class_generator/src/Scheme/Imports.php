<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Scheme;

use Drupal\bundle_class_generator\Generator\TwigExtension;

/**
 * Tracks the classes a generated file imports and the names it uses for them.
 */
final class Imports {

  /**
   * The name each imported class is used by, keyed by class.
   *
   * @var array<string, string>
   */
  protected array $names = [];

  /**
   * Constructs the tracker.
   *
   * @param string $namespace
   *   The namespace of the file.
   * @param list<string> $reserved
   *   Short names of classes declared in that namespace.
   */
  public function __construct(
    protected readonly string $namespace,
    protected readonly array $reserved = [],
  ) {}

  /**
   * Gets the name the file uses for a class, importing it when needed.
   *
   * @param string $class
   *   The fully qualified class name, without a leading backslash.
   * @param string $alias_prefix
   *   The prefix of the alias when the short name is taken.
   */
  public function name(string $class, string $alias_prefix = 'Upstream'): string {
    $class = ltrim($class, '\\');
    $position = strrpos($class, '\\');
    $short = $position === FALSE ? $class : substr($class, $position + 1);
    $namespace = $position === FALSE ? '' : substr($class, 0, $position);

    if ($namespace === $this->namespace) {
      return $short;
    }

    if (isset($this->names[$class])) {
      return $this->names[$class];
    }

    $candidate = $short;
    $suffix = 1;

    while ($this->isTaken($candidate)) {
      $candidate = $alias_prefix . $short . ($suffix > 1 ? $suffix : '');
      $suffix++;
    }

    $this->names[$class] = $candidate;

    return $candidate;
  }

  /**
   * Checks whether a short name is declared or already imported.
   *
   * PHP compares class names case-insensitively, so the check does too.
   */
  protected function isTaken(string $name): bool {
    $taken = array_map(strtolower(...), [...$this->reserved, ...array_values($this->names)]);

    return in_array(strtolower($name), $taken, TRUE);
  }

  /**
   * Imports a class under a given alias.
   *
   * @param string $class
   *   The fully qualified class name, without a leading backslash.
   * @param string $alias
   *   The alias.
   */
  public function alias(string $class, string $alias): string {
    $this->names[ltrim($class, '\\')] = $alias;

    return $alias;
  }

  /**
   * Gets the import statements, without 'use' and the semicolon.
   *
   * @return list<string>
   *   The imports, sorted case-insensitively.
   */
  public function lines(): array {
    $lines = [];

    foreach ($this->names as $class => $name) {
      $lines[] = str_ends_with($class, '\\' . $name) || $class === $name ? $class : $class . ' as ' . $name;
    }

    return TwigExtension::sortImports($lines);
  }

}
