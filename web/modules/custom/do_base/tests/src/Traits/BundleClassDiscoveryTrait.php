<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Traits;

use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Finds the bundle classes the custom modules declare with #[Bundle].
 */
trait BundleClassDiscoveryTrait {

  /**
   * Finds every class under a custom module's Entity namespace with #[Bundle].
   *
   * @return array<class-string, array{entity_type: string, bundle: string}>
   *   The entity type ID and bundle of each bundle class, keyed by class.
   */
  protected static function discoverBundleClasses(): array {
    $custom = dirname(__DIR__, 4);
    $classes = [];

    foreach (glob($custom . '/*/src/Entity', GLOB_ONLYDIR) ?: [] as $directory) {
      $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));

      foreach ($files as $file) {
        $class = static::declaredClass((string) $file);

        if ($class === NULL) {
          continue;
        }

        foreach (new \ReflectionClass($class)->getAttributes(Bundle::class) as $attribute) {
          $arguments = $attribute->getArguments();
          $classes[$class] = ['entity_type' => (string) $arguments['entityType'], 'bundle' => (string) ($arguments['bundle'] ?? $arguments['entityType'])];
        }
      }
    }

    ksort($classes);

    return $classes;
  }

  /**
   * Reads the fully qualified name of the class a PHP file declares.
   *
   * @return class-string|null
   *   The class name, or NULL when the file declares no loadable class.
   */
  protected static function declaredClass(string $file): ?string {
    if (!str_ends_with($file, '.php')) {
      return NULL;
    }

    $source = (string) file_get_contents($file);

    if (!preg_match('/^namespace ([^;]+);/m', $source, $namespace) || !preg_match('/^(?:abstract |final )*class (\w+)/m', $source, $class)) {
      return NULL;
    }

    $name = $namespace[1] . '\\' . $class[1];

    return class_exists($name) ? $name : NULL;
  }

}
