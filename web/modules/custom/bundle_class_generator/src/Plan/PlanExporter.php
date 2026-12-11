<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\bundle_class_generator\Generator\Generator;
use Drupal\bundle_class_generator\Scheme\ConceptTraitScheme;

/**
 * Rebuilds a plan from the code a module already contains.
 *
 * Concepts, method names, ID getters, class names and hand-written traits
 * are read from the generated classes and their #[ReadsField] markers.
 * Source and registration come from the module's info file, because code
 * cannot record them.
 */
final class PlanExporter {

  /**
   * The key of the layer settings in a module's info file.
   */
  public const string INFO_KEY = 'bundle_class_generator';

  public function __construct(
    protected readonly PlanLoader $loader = new PlanLoader(),
  ) {}

  /**
   * Exports the layers of some modules into 1 plan.
   *
   * @param array<string, array{path: string, info: array<string, mixed>}> $modules
   *   The directory and parsed info file of each module, from upstream to
   *   site.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When a module has no layer settings or no generated code.
   */
  public function export(array $modules): Plan {
    $layers = [];
    $errors = [];

    foreach ($modules as $module => ['path' => $path, 'info' => $info]) {
      $settings = $info[self::INFO_KEY] ?? NULL;

      if (!is_array($settings)) {
        $errors[] = sprintf('Module %s has no "%s" settings in its info file.', $module, self::INFO_KEY);
        continue;
      }

      $layer = $this->exportLayer($module, $path, $settings);

      if ($layer === NULL) {
        $errors[] = sprintf('Module %s contains no generated code.', $module);
        continue;
      }

      $layers[] = $layer;
    }

    if ($errors !== []) {
      throw new PlanException($errors);
    }

    return $this->loader->fromArray(['scheme' => ConceptTraitScheme::ID, 'layers' => $layers]);
  }

  /**
   * Exports 1 layer.
   *
   * @param string $module
   *   The module.
   * @param string $path
   *   The module directory.
   * @param array<string, mixed> $settings
   *   The layer settings from the info file.
   *
   * @return array<string, mixed>|null
   *   The layer in its array form, or NULL when the module holds no
   *   generated code.
   */
  protected function exportLayer(string $module, string $path, array $settings): ?array {
    $namespace = is_string($settings['namespace'] ?? NULL) ? $settings['namespace'] : 'Drupal\\' . $module . '\\Entity';
    $entity_types = array_values(array_map(strval(...), is_array($settings['entity_types'] ?? NULL) ? $settings['entity_types'] : []));
    $by_namespace = array_combine(array_map(Naming::camel(...), $entity_types), $entity_types);
    $declarations = $this->declarations($path, $namespace);

    if (!in_array(TRUE, array_column($declarations, 'generated'), TRUE)) {
      return NULL;
    }

    $concepts = [];
    $manual = [];
    $id_getters = [];

    foreach ($declarations as $name => $declaration) {
      $short = substr($name, (int) strrpos($name, '\\') + 1);
      $sub = substr($name, strlen($namespace) + 1, -strlen($short) - 1);

      if ($declaration['type'] !== 'interface' || !str_ends_with($short, 'FieldInterface')) {
        continue;
      }

      $concept = substr($short, 0, -strlen('FieldInterface'));
      $methods = [];

      foreach ($entity_types as $entity_type_id) {
        $trait = $namespace . '\\' . Naming::camel($entity_type_id) . '\\' . $concept . 'FieldTrait';

        if (!isset($declarations[$trait])) {
          continue;
        }

        foreach ($this->accessors($trait) as $field_name => $accessor) {
          $methods[$accessor['method']][$entity_type_id] = $field_name;
          $id_getters += $accessor['id_getter'] === NULL ? [] : [$field_name => $accessor['id_getter']];
        }
      }

      $description = $this->description($name);
      $concepts[$concept] = ['scope' => $sub === '' ? Concept::SHARED : ($by_namespace[$sub] ?? mb_strtolower($sub))];
      $concepts[$concept] += $description === NULL ? [] : ['description' => $description];
      $concepts[$concept]['methods'] = $this->sortMethods($name, $methods);

      if (!$declaration['generated']) {
        $manual[] = $concept;
      }
    }

    [$bundle_prefixes, $class_names, $traits, $plain] = $this->bundles($declarations, $namespace, $by_namespace);
    [$prefixes, $method_names] = $this->methodNames($plain, $entity_types);

    foreach ($plain as $entity_type_id => $accessors) {
      foreach ($accessors as $field_name => $accessor) {
        $id_getters += $accessor['id_getter'] === NULL ? [] : [$field_name => $accessor['id_getter']];
      }
    }

    ksort($concepts);
    ksort($id_getters);
    $bundles = [];

    foreach ($class_names as $key => $class) {
      $bundles[$key]['class'] = $class;
    }

    foreach ($traits as $key => $list) {
      $bundles[$key]['traits'] = $list;
    }

    ksort($bundles);

    return [
      'module' => $module,
      'namespace' => $namespace,
      'source' => $settings['source'] ?? NULL,
      'source_dir' => $settings['source_dir'] ?? NULL,
      'registration' => $settings['registration'] ?? NULL,
      'entity_types' => array_combine($entity_types, array_map(static fn(string $entity_type_id): array => ['prefixes' => $prefixes[$entity_type_id] ?? []], $entity_types)),
      'bundle_prefixes' => $bundle_prefixes,
      'concepts' => $concepts,
      'manual' => $manual,
      'id_getters' => $id_getters,
      'method_names' => $method_names,
      'bundles' => $bundles,
      'exclude' => $settings['exclude'] ?? [],
    ];
  }

  /**
   * Lists the classes, interfaces and traits under a module namespace.
   *
   * @param string $path
   *   The module directory.
   * @param string $namespace
   *   The root namespace of the generated code.
   *
   * @return array<string, array{type: string, generated: bool}>
   *   The declaration type and whether it is generated, keyed by name and
   *   sorted.
   */
  protected function declarations(string $path, string $namespace): array {
    $directory = $path . '/' . substr(ConceptTraitScheme::path((string) explode('\\', $namespace)[1], $namespace, 'X'), 0, -6);
    $declarations = [];

    if (!is_dir($directory)) {
      return [];
    }

    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
      $content = (string) file_get_contents((string) $file->getPathname());

      if (!str_ends_with((string) $file->getPathname(), '.php') || !preg_match('/^namespace ([^;]+);/m', $content, $ns) || !preg_match('/^(?:abstract |final )*(class|interface|trait) (\w+)/m', $content, $match)) {
        continue;
      }

      $declarations[$ns[1] . '\\' . $match[2]] = ['type' => $match[1], 'generated' => Generator::isGenerated($content)];
    }

    ksort($declarations);

    return $declarations;
  }

  /**
   * Reads the accessors a class or trait declares itself.
   *
   * @param class-string $class
   *   The class or trait.
   *
   * @return array<string, array{method: string, id_getter: string|null}>
   *   The method name base and ID getter base, keyed by field name in
   *   declaration order.
   */
  protected function accessors(string $class): array {
    $setters = [];
    $getters = [];

    foreach (new \ReflectionClass($class)->getMethods() as $method) {
      if ($method->getDeclaringClass()->getName() !== $class || $method->getFileName() !== new \ReflectionClass($class)->getFileName()) {
        continue;
      }

      foreach ($method->getAttributes(ReadsField::class) as $attribute) {
        $field_name = (string) ($attribute->getArguments()[0] ?? $attribute->getArguments()['fieldName'] ?? '');

        if (str_starts_with($method->getName(), 'set')) {
          $setters[$field_name] = substr($method->getName(), 3);
        }
        elseif (str_starts_with($method->getName(), 'get')) {
          $getters[$field_name][] = substr($method->getName(), 3);
        }
      }
    }

    $accessors = [];

    foreach ($setters as $field_name => $base) {
      $others = array_values(array_diff($getters[$field_name] ?? [], [$base]));
      $accessors[$field_name] = ['method' => $base, 'id_getter' => count($others) === 1 && str_ends_with($others[0], 'Ids') ? $others[0] : NULL];
    }

    return $accessors;
  }

  /**
   * Reads the bundle classes of a layer.
   *
   * @param array<string, array{type: string, generated: bool}> $declarations
   *   The declarations under the layer namespace.
   * @param string $namespace
   *   The root namespace.
   * @param array<string, string> $by_namespace
   *   Entity type IDs, keyed by sub-namespace.
   *
   * @return array{list<string>, array<string, string>, array<string, list<string>>, array<string, array<string, array{method: string, id_getter: string|null}>>}
   *   The bundle prefixes, class names that differ from the derived name,
   *   hand-written traits, and plain accessors by entity type.
   */
  protected function bundles(array $declarations, string $namespace, array $by_namespace): array {
    $classes = [];

    foreach ($declarations as $name => $declaration) {
      $sub = substr($name, strlen($namespace) + 1, (int) strrpos($name, '\\') - strlen($namespace) - 1);

      if ($declaration['type'] === 'class' && $declaration['generated'] && isset($by_namespace[$sub]) && defined($name . '::BUNDLE')) {
        $classes[$name] = $by_namespace[$sub];
      }
    }

    $prefixes = [];

    foreach ($classes as $name => $entity_type_id) {
      $short = substr($name, (int) strrpos($name, '\\') + 1);
      $bundle = (string) constant($name . '::BUNDLE');
      $snake = Naming::snake($short);

      if ($bundle !== $snake && str_ends_with($bundle, $snake)) {
        $prefixes[] = substr($bundle, 0, -strlen($snake));
      }
    }

    $prefixes = array_values(array_unique($prefixes));
    sort($prefixes);
    $layer = new Layer('x', $namespace, Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, [], $prefixes);
    $class_names = [];
    $traits = [];
    $plain = [];

    foreach ($classes as $name => $entity_type_id) {
      $short = substr($name, (int) strrpos($name, '\\') + 1);
      $bundle = (string) constant($name . '::BUNDLE');
      $key = $entity_type_id . '.' . $bundle;

      if (Naming::className($layer, $entity_type_id, $bundle) !== $short) {
        $class_names[$key] = $short;
      }

      foreach (class_uses($name) ?: [] as $trait) {
        $is_concept = str_ends_with($trait, 'FieldTrait');
        $is_generated = isset($declarations[$trait]) && $declarations[$trait]['generated'];

        if (!$is_concept && !$is_generated) {
          $traits[$key][] = str_starts_with($trait, substr($name, 0, (int) strrpos($name, '\\')) . '\\') ? substr($trait, (int) strrpos($trait, '\\') + 1) : $trait;
        }
      }

      $plain[$entity_type_id] = ($plain[$entity_type_id] ?? []) + $this->accessors($name);
    }

    ksort($class_names);
    ksort($traits);

    return [$prefixes, $class_names, $traits, $plain];
  }

  /**
   * Picks field prefixes per entity type and lists names they cannot derive.
   *
   * A prefix is the part of a field name before the snake_case form of its
   * method name. Prefixes that 2 or more fields share are kept, or the most
   * common one when none is shared. Every method the kept prefixes do not
   * derive is recorded by name.
   *
   * @param array<string, array<string, array{method: string, id_getter: string|null}>> $plain
   *   Plain accessors by entity type and field name.
   * @param list<string> $entity_types
   *   The entity type IDs.
   *
   * @return array{array<string, list<string>>, array<string, string>}
   *   The prefixes by entity type, and the method names by field name.
   */
  protected function methodNames(array $plain, array $entity_types): array {
    $prefixes = [];
    $method_names = [];

    foreach ($entity_types as $entity_type_id) {
      $counts = [];

      foreach ($plain[$entity_type_id] ?? [] as $field_name => $accessor) {
        $snake = Naming::snake($accessor['method']);

        if (str_ends_with($field_name, $snake) && $field_name !== $snake) {
          $prefix = substr($field_name, 0, -strlen($snake));
          $counts[$prefix] = ($counts[$prefix] ?? 0) + 1;
        }
      }

      arsort($counts);
      $shared = array_keys(array_filter($counts, static fn(int $count): bool => $count > 1));
      $prefixes[$entity_type_id] = array_map(strval(...), $shared === [] ? array_slice(array_keys($counts), 0, 1) : $shared);
      sort($prefixes[$entity_type_id]);
      $layer = new Layer('x', 'x', Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, [$entity_type_id => $prefixes[$entity_type_id]]);

      foreach ($plain[$entity_type_id] ?? [] as $field_name => $accessor) {
        if (Naming::methodName($layer, $entity_type_id, $field_name) !== $accessor['method']) {
          $method_names[$field_name] = $accessor['method'];
        }
      }
    }

    ksort($method_names);

    return [$prefixes, $method_names];
  }

  /**
   * Orders a concept's methods as its interface declares them.
   *
   * @param class-string $interface
   *   The concept interface.
   * @param array<string, array<string, string>> $methods
   *   Field names keyed by method name and entity type ID.
   *
   * @return array<string, array<string, string>>
   *   The methods in declaration order.
   */
  protected function sortMethods(string $interface, array $methods): array {
    $sorted = [];

    foreach (new \ReflectionClass($interface)->getMethods() as $method) {
      $base = substr($method->getName(), 3);

      if (str_starts_with($method->getName(), 'set') && isset($methods[$base])) {
        $sorted[$base] = $methods[$base];
      }
    }

    return $sorted + $methods;
  }

  /**
   * Reads a concept description that differs from the default.
   *
   * @param class-string $interface
   *   The concept interface.
   */
  protected function description(string $interface): ?string {
    $concept = substr($interface, (int) strrpos($interface, '\\') + 1, -strlen('FieldInterface'));

    if (!preg_match('/^ \* Defines the (.+) fields of /m', (string) new \ReflectionClass($interface)->getDocComment(), $match) || $match[1] === Concept::defaultDescription($concept)) {
      return NULL;
    }

    return $match[1];
  }

}
