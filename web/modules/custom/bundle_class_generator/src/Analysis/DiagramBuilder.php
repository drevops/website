<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Analysis;

/**
 * Draws bundle classes with their parents, interfaces, traits and methods.
 */
final readonly class DiagramBuilder {

  public function __construct(
    protected ClassInspector $classInspector,
  ) {}

  /**
   * Renders the diagram of the bundle classes of some entity types.
   *
   * @param list<string> $entity_type_ids
   *   The entity types.
   * @param list<string> $bundles
   *   Bundles to keep, or an empty list for every bundle.
   * @param list<string> $modules
   *   Modules whose classes, interfaces and traits to keep, or an empty list
   *   for every module.
   * @param bool $methods
   *   Whether to list each class's methods.
   * @param string $format
   *   The format: 'ascii' or 'mermaid'.
   */
  public function render(array $entity_type_ids, array $bundles, array $modules, bool $methods, string $format): string {
    $nodes = [];

    foreach ($this->classInspector->bundleClasses($entity_type_ids, $bundles) as $entity_type_id => $classes) {
      foreach ($classes as $bundle => $class) {
        $keep = fn(string $name): bool => $modules === [] || in_array(ClassInspector::moduleOf($name), $modules, TRUE);

        if (!$keep($class)) {
          continue;
        }

        $traits = [];

        foreach (array_filter($this->classInspector->traits($class), fn(string $trait): bool => $keep($trait) && $this->classInspector->isInspected($trait)) as $trait) {
          $traits[ClassInspector::moduleOf($trait)][] = $trait;
        }

        ksort($traits);

        $nodes[] = [
          'bundle' => $entity_type_id . '.' . $bundle,
          'class' => $class,
          'parents' => array_values(array_filter($this->classInspector->parents($class), $keep)),
          'interfaces' => array_values(array_filter($this->classInspector->interfaces($class), $keep)),
          'traits' => $traits,
          'methods' => $methods ? $this->methods($class) : [],
        ];
      }
    }

    return $format === 'mermaid' ? $this->mermaid($nodes) : $this->ascii($nodes);
  }

  /**
   * Lists the public methods declared in inspected code, by declarer.
   *
   * @param class-string $class
   *   The bundle class.
   *
   * @return array<string, list<string>>
   *   Method names, keyed by the declaring class or trait.
   */
  protected function methods(string $class): array {
    $methods = [];
    $traits = $this->classInspector->traits($class);

    foreach (new \ReflectionClass($class)->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
      $declarer = $method->getDeclaringClass()->getName();

      foreach ($traits as $trait) {
        if (new \ReflectionClass($trait)->getFileName() === $method->getFileName() && method_exists($trait, $method->getName())) {
          $declarer = $trait;
        }
      }

      if ($this->classInspector->isInspected($declarer)) {
        $methods[$declarer][] = $method->getName() . '()';
      }
    }

    ksort($methods);

    return array_map(static function (array $names): array {
      sort($names);

      return $names;
    }, $methods);
  }

  /**
   * Draws nodes as an ASCII tree.
   *
   * @param list<array<string, mixed>> $nodes
   *   The bundle classes.
   */
  protected function ascii(array $nodes): string {
    $output = '';

    foreach ($nodes as $node) {
      $branches = [];

      foreach ($node['parents'] as $parent) {
        $branches[] = ['extends ' . $parent, []];
      }

      if ($node['interfaces'] !== []) {
        $branches[] = ['implements', $node['interfaces']];
      }

      foreach ($node['traits'] as $module => $traits) {
        $branches[] = ['uses traits from ' . $module, $traits];
      }

      foreach ($node['methods'] as $declarer => $methods) {
        $branches[] = ['methods of ' . $declarer, $methods];
      }

      $output .= $node['class'] . ' (' . $node['bundle'] . ")\n";

      foreach ($branches as $index => [$label, $leaves]) {
        $last = $index === count($branches) - 1;
        $output .= ($last ? '`-- ' : '|-- ') . $label . "\n";

        foreach ($leaves as $leaf_index => $leaf) {
          $output .= ($last ? '    ' : '|   ') . ($leaf_index === count($leaves) - 1 ? '`-- ' : '|-- ') . $leaf . "\n";
        }
      }

      $output .= "\n";
    }

    return $output;
  }

  /**
   * Draws nodes as a Mermaid class diagram.
   *
   * @param list<array<string, mixed>> $nodes
   *   The bundle classes.
   */
  protected function mermaid(array $nodes): string {
    // A class can be both a bundle class and the parent of another one, so
    // its bundles and members are collected before any class is drawn.
    $classes = [];
    $edges = [];
    $declare = static function (string $name, string $stereotype, array $members = [], bool $is_bundle = FALSE) use (&$classes): string {
      $id = str_replace('\\', '_', ltrim($name, '\\'));
      $label = substr($name, (int) strrpos($name, '\\') + 1);
      $classes[$id] ??= ['label' => $label, 'stereotype' => $stereotype, 'bundles' => [], 'members' => []];
      $classes[$id]['members'] = array_values(array_unique([...$classes[$id]['members'], ...$members]));

      if ($is_bundle) {
        $classes[$id]['bundles'][] = $stereotype;
      }

      return $id;
    };

    foreach ($nodes as $node) {
      $members = array_merge(...array_values($node['methods']) ?: [[]]);
      $id = $declare($node['class'], $node['bundle'], $members, TRUE);
      $child = $id;

      foreach ($node['parents'] as $parent) {
        $parent_id = $declare($parent, ClassInspector::moduleOf($parent));
        $edges[] = sprintf('  %s <|-- %s', $parent_id, $child);
        $child = $parent_id;
      }

      foreach ($node['interfaces'] as $interface) {
        $edges[] = sprintf('  %s <|.. %s', $declare($interface, 'interface'), $id);
      }

      foreach ($node['traits'] as $traits) {
        foreach ($traits as $trait) {
          $edges[] = sprintf('  %s ..> %s : uses', $id, $declare($trait, 'trait'));
        }
      }
    }

    $lines = ['classDiagram'];

    foreach ($classes as $id => $class) {
      $lines[] = sprintf('  class %s["%s"] {', $id, $class['label']);
      $lines[] = '    <<' . ($class['bundles'] === [] ? $class['stereotype'] : implode(', ', $class['bundles'])) . '>>';

      foreach ($class['members'] as $member) {
        $lines[] = '    +' . $member;
      }

      $lines[] = '  }';
    }

    return implode("\n", [...$lines, ...array_values(array_unique($edges))]) . "\n";
  }

}
