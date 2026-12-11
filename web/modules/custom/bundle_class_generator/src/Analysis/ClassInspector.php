<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Analysis;

use Drupal\Core\Entity\EntityTypeBundleInfoInterface;

/**
 * Reads bundle classes: their hierarchy and the fields their methods read.
 *
 * Only code outside Drupal core and vendor packages is inspected, so the
 * methods of core entity classes never count as accessors. Field reads are
 * found by parsing each method body for literal field names.
 */
final class ClassInspector {

  /**
   * Accessors already read, keyed by class.
   *
   * @var array<string, list<\Drupal\bundle_class_generator\Analysis\AccessorInfo>>
   */
  protected array $accessors = [];

  public function __construct(
    protected readonly EntityTypeBundleInfoInterface $entityTypeBundleInfo,
    protected readonly string $root,
    protected readonly FieldReadParser $fieldReadParser = new FieldReadParser(),
  ) {}

  /**
   * Resolves the class each bundle loads as, as core resolves it.
   *
   * @param list<string> $entity_type_ids
   *   The entity types, or an empty list for every entity type.
   * @param list<string> $bundles
   *   Bundles to keep, or an empty list for every bundle.
   *
   * @return array<string, array<string, class-string>>
   *   The classes, keyed by entity type ID and bundle, both sorted. Bundles
   *   without a bundle class are left out.
   */
  public function bundleClasses(array $entity_type_ids, array $bundles = []): array {
    $classes = [];
    $entity_type_ids = $entity_type_ids === [] ? array_map(strval(...), array_keys($this->entityTypeBundleInfo->getAllBundleInfo())) : $entity_type_ids;

    foreach ($entity_type_ids as $entity_type_id) {
      foreach ($this->entityTypeBundleInfo->getBundleInfo($entity_type_id) as $bundle => $info) {
        $class = $info['class'] ?? NULL;

        if (is_string($class) && class_exists($class) && ($bundles === [] || in_array((string) $bundle, $bundles, TRUE))) {
          $classes[$entity_type_id][(string) $bundle] = $class;
        }
      }

      if (isset($classes[$entity_type_id])) {
        ksort($classes[$entity_type_id]);
      }
    }

    ksort($classes);

    return $classes;
  }

  /**
   * Gets the module a class or trait belongs to by its namespace.
   */
  public static function moduleOf(string $name): string {
    $parts = explode('\\', ltrim($name, '\\'));

    return $parts[0] === 'Drupal' && isset($parts[2]) ? $parts[1] : mb_strtolower($parts[0]);
  }

  /**
   * Checks whether a class or trait is inspected rather than treated as core.
   *
   * @param class-string $name
   *   The class, interface or trait.
   */
  public function isInspected(string $name): bool {
    $file = new \ReflectionClass($name)->getFileName();

    return is_string($file) && !str_starts_with($file, $this->root . '/core/') && !str_contains($file, '/vendor/');
  }

  /**
   * Lists the inspected ancestors of a class, nearest first.
   *
   * @return list<class-string>
   *   The parent classes outside core.
   */
  public function parents(string $class): array {
    return array_values(array_filter(array_values(class_parents($class) ?: []), $this->isInspected(...)));
  }

  /**
   * Lists the inspected interfaces a class implements.
   *
   * @return list<class-string>
   *   The interfaces, sorted.
   */
  public function interfaces(string $class): array {
    $interfaces = array_values(array_filter(array_values(class_implements($class) ?: []), $this->isInspected(...)));
    sort($interfaces);

    return $interfaces;
  }

  /**
   * Lists the traits of a class, its parents and their traits.
   *
   * @return list<class-string>
   *   The trait names in discovery order.
   */
  public function traits(string $class): array {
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

  /**
   * Lists the methods of a class that read or write fields.
   *
   * @param class-string $class
   *   The class.
   *
   * @return list<\Drupal\bundle_class_generator\Analysis\AccessorInfo>
   *   The accessors, 1 per method and field, sorted by method name.
   */
  public function accessors(string $class): array {
    if (isset($this->accessors[$class])) {
      return $this->accessors[$class];
    }

    $accessors = [];
    $traits = $this->traits($class);

    foreach (new \ReflectionClass($class)->getMethods() as $method) {
      $declarer = $this->declarer($method, $traits);

      if ($declarer === NULL || !$this->isInspected($declarer)) {
        continue;
      }

      $source = $this->source($method);
      $direct = $this->fieldReadParser->directReads($source);

      foreach ($this->fieldReadParser->parse($source) as $field) {
        $accessors[] = new AccessorInfo($method->getName(), $field, $declarer, self::moduleOf($declarer), in_array($field, $direct, TRUE));
      }
    }

    usort($accessors, static fn(AccessorInfo $a, AccessorInfo $b): int => $a->method <=> $b->method ?: $a->field <=> $b->field);
    $this->accessors[$class] = $accessors;

    return $accessors;
  }

  /**
   * Finds the class or trait whose file holds a method.
   *
   * Reflection reports the using class as the declarer of a trait method, so
   * the trait is found by the file the method is written in.
   *
   * @param \ReflectionMethod $method
   *   The method.
   * @param list<class-string> $traits
   *   The traits of the class.
   *
   * @return class-string|null
   *   The declaring class or trait, or NULL when no trait holds the method.
   */
  public function declarer(\ReflectionMethod $method, array $traits): ?string {
    $file = $method->getFileName();

    if ($file === $method->getDeclaringClass()->getFileName()) {
      return $method->getDeclaringClass()->getName();
    }

    // An alias such as 'getTeaser as getIntro' names a method the trait lacks.
    $aliases = $method->getDeclaringClass()->getTraitAliases();
    $name = isset($aliases[$method->getName()]) ? explode('::', $aliases[$method->getName()])[1] : $method->getName();

    foreach ($traits as $trait) {
      if (new \ReflectionClass($trait)->getFileName() === $file && method_exists($trait, $name)) {
        return $trait;
      }
    }

    return NULL;
  }

  /**
   * Reads the source of a method.
   */
  public function source(\ReflectionMethod $method): string {
    $lines = file((string) $method->getFileName()) ?: [];

    return implode('', array_slice($lines, (int) $method->getStartLine() - 1, (int) $method->getEndLine() - (int) $method->getStartLine() + 1));
  }

}
