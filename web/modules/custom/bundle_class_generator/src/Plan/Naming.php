<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

/**
 * Derives method and class names from field and bundle names.
 */
final class Naming {

  /**
   * Converts a snake_case name to PascalCase.
   */
  public static function camel(string $name): string {
    return str_replace(' ', '', ucwords(str_replace('_', ' ', $name)));
  }

  /**
   * Converts a PascalCase name to snake_case.
   */
  public static function snake(string $name): string {
    return mb_strtolower((string) preg_replace('/(?<=[a-z0-9])[A-Z]|(?<=[A-Z])[A-Z](?=[a-z])/', '_$0', $name));
  }

  /**
   * Removes the longest matching prefix from a name.
   *
   * @param string $name
   *   The name.
   * @param list<string> $prefixes
   *   The candidate prefixes.
   */
  public static function strip(string $name, array $prefixes): string {
    usort($prefixes, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));

    foreach ($prefixes as $prefix) {
      if ($prefix !== '' && str_starts_with($name, $prefix) && strlen($name) > strlen($prefix)) {
        return substr($name, strlen($prefix));
      }
    }

    return $name;
  }

  /**
   * Checks whether a name matches any pattern.
   *
   * In a pattern, '*' matches any run of characters and '?' matches 1.
   *
   * @param string $name
   *   The name.
   * @param list<string> $patterns
   *   The names or patterns.
   */
  public static function matches(string $name, array $patterns): bool {
    $wildcards = ['\\*' => '.*', '\\?' => '.'];

    return array_any($patterns, fn(string $pattern): bool => preg_match('/^' . strtr(preg_quote($pattern, '/'), $wildcards) . '$/', $name) === 1);
  }

  /**
   * Derives the method name base of a field that has no explicit name.
   */
  public static function methodName(Layer $layer, string $entity_type_id, string $field_name): string {
    $prefixes = $layer->entityTypes[$entity_type_id] ?? [];
    $prefixes[] = 'field_';

    return $layer->methodNames[$field_name] ?? self::camel(self::strip($field_name, $prefixes));
  }

  /**
   * Derives the short class name of a bundle class.
   */
  public static function className(Layer $layer, string $entity_type_id, string $bundle): string {
    return $layer->classNames[$entity_type_id . '.' . $bundle] ?? self::camel(self::strip($bundle, $layer->bundlePrefixes));
  }

}
