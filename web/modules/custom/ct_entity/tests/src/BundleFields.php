<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity;

/**
 * Lists the fields a bundle class reads.
 *
 * A field trait names its fields in its docblock, and a plain method names
 * its field as a string literal in the bundle class itself.
 */
final class BundleFields {

  /**
   * Gets the fields the traits of a class read.
   *
   * @param class-string $class
   *   The bundle class.
   *
   * @return array<string, class-string>
   *   The trait reading each field, keyed by field name.
   */
  public static function fromTraits(string $class): array {
    $fields = [];

    foreach (self::traits($class) as $trait) {
      preg_match_all("/'(field_[a-z0-9_]+)'/", (string) new \ReflectionClass($trait)->getDocComment(), $matches);

      foreach ($matches[1] as $field_name) {
        $fields[$field_name] = $trait;
      }
    }

    return $fields;
  }

  /**
   * Gets the fields the methods of a class and its entity layer parents read.
   *
   * @param class-string $class
   *   The bundle class.
   *
   * @return array<string, class-string>
   *   The class declaring each field's method, keyed by field name.
   */
  public static function fromMethods(string $class): array {
    $fields = [];
    $classes = array_filter([$class, ...array_values(class_parents($class) ?: [])], static fn(string $name): bool => (bool) preg_match('/^Drupal\\\\(ct|do)_entity\\\\/', $name));

    foreach (array_reverse($classes) as $name) {
      preg_match_all("/'(field_[a-z0-9_]+)'/", (string) file_get_contents((string) new \ReflectionClass($name)->getFileName()), $matches);

      foreach ($matches[1] as $field_name) {
        $fields[$field_name] = $name;
      }
    }

    return $fields;
  }

  /**
   * Gets every field a class reads.
   *
   * @param class-string $class
   *   The bundle class.
   *
   * @return list<string>
   *   The field names, sorted.
   */
  public static function all(string $class): array {
    $fields = array_keys(self::fromTraits($class) + self::fromMethods($class));
    sort($fields);

    return $fields;
  }

  /**
   * Gets the traits of a class, its parents and their traits.
   *
   * @param class-string $class
   *   The class.
   *
   * @return list<class-string>
   *   The trait names.
   */
  protected static function traits(string $class): array {
    $pending = [$class, ...array_values(class_parents($class) ?: [])];
    $traits = [];

    while ($pending !== []) {
      foreach (class_uses(array_shift($pending)) ?: [] as $trait) {
        if (!in_array($trait, $traits, TRUE)) {
          $traits[] = $trait;
          $pending[] = $trait;
        }
      }
    }

    return $traits;
  }

}
