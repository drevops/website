<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

use Drupal\bundle_class_generator\Analysis\FieldReadParser;
use Drupal\bundle_class_generator\Scheme\ConceptTraitScheme;
use Drupal\Core\Entity\Attribute\Bundle;

/**
 * Rebuilds the plan of 1 layer from the code a module already contains.
 *
 * Concepts, method names, ID getters, class names and hand-written traits
 * are read from the classes, and field names from the accessor bodies. The
 * entity types and the registration are read from the code too. The source,
 * the exclusions and the hand-written concepts come from settings, because
 * code cannot record them.
 */
final readonly class PlanExporter {

  public function __construct(
    protected FieldReadParser $fieldReadParser = new FieldReadParser(),
  ) {}

  /**
   * Exports the layer of 1 module.
   *
   * @param string $module
   *   The module.
   * @param string $path
   *   The module directory.
   * @param array<string, mixed> $settings
   *   Settings the code cannot show: 'namespace', 'source_dir', 'entity_types'
   *   to fix their order, 'exclude' and 'manual'.
   *
   * @return array<string, mixed>
   *   The layer in its plan array form.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the module holds no bundle class or concept interface.
   */
  public function layer(string $module, string $path, array $settings): array {
    $namespace = is_string($settings['namespace'] ?? NULL) ? $settings['namespace'] : 'Drupal\\' . $module . '\\Entity';
    $declarations = $this->declarations($path, $namespace);
    $entity_types = $this->strings($settings['entity_types'] ?? []) ?: $this->entityTypes($declarations, $namespace);
    $manual = $this->strings($settings['manual'] ?? []);
    $by_namespace = array_combine(array_map(Naming::camel(...), $entity_types), $entity_types);

    if ($entity_types === []) {
      throw new PlanException([sprintf('Module %s contains no bundle class or concept trait under %s.', $module, $namespace)]);
    }

    $concepts = [];
    $id_getters = [];

    foreach ($declarations as $name => $type) {
      $short = substr($name, (int) strrpos($name, '\\') + 1);
      $sub = substr($name, strlen($namespace) + 1, -strlen($short) - 1);

      if ($type !== 'interface' || !str_ends_with($short, 'FieldInterface')) {
        continue;
      }

      $concept = substr($short, 0, -strlen('FieldInterface'));
      $methods = [];

      foreach ($entity_types as $entity_type_id) {
        /** @var class-string $trait */
        $trait = $namespace . '\\' . Naming::camel($entity_type_id) . '\\' . $concept . 'FieldTrait';

        if (!isset($declarations[$trait])) {
          continue;
        }

        foreach ($this->accessors($trait) as $field_name => $accessor) {
          $methods[$accessor['method']][$entity_type_id] = $field_name;

          // A hand-written trait may add getters of its own, which are not
          // generated ID getters.
          if (!in_array($concept, $manual, TRUE) && $accessor['id_getter'] !== NULL) {
            $id_getters[$field_name] = $accessor['id_getter'];
          }
        }
      }

      // An interface without concept traits is not a concept.
      if ($methods === []) {
        continue;
      }

      $description = $this->description($name);
      $concepts[$concept] = ['scope' => $sub === '' ? Concept::SHARED : ($by_namespace[$sub] ?? mb_strtolower($sub))];
      $concepts[$concept] += $description === NULL ? [] : ['description' => $description];
      $concepts[$concept]['methods'] = $this->sortMethods($name, $methods);
    }

    [$bundle_prefixes, $class_names, $traits, $plain, $registrations] = $this->bundles($declarations, $namespace, $by_namespace);
    $attributed = array_keys(array_filter($registrations));
    $hook = is_file($path . '/src/Hook/EntityBundleInfoAlterHook.php');

    if ($hook && $attributed !== [] && count($attributed) < count($registrations)) {
      throw new PlanException([sprintf('Module %s registers %s with #[Bundle] and its other bundle classes through EntityBundleInfoAlterHook. A layer uses 1 registration, so give every class #[Bundle] or none before you export it.', $module, implode(', ', $attributed))]);
    }
    [$prefixes, $method_names] = $this->methodNames($plain, $entity_types);

    foreach ($plain as $accessors) {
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
    $source_dir = is_string($settings['source_dir'] ?? NULL) && $settings['source_dir'] !== '' ? $settings['source_dir'] : NULL;

    return [
      'module' => $module,
      'namespace' => $namespace,
      'source' => $source_dir === NULL ? Layer::SOURCE_SITE : Layer::SOURCE_DIR,
      'source_dir' => $source_dir,
      'registration' => $attributed !== [] || !$hook ? Layer::REGISTRATION_ATTRIBUTE : Layer::REGISTRATION_FILL_IN,
      'entity_types' => array_combine($entity_types, array_map(static fn(string $entity_type_id): array => ['prefixes' => $prefixes[$entity_type_id] ?? []], $entity_types)),
      'bundle_prefixes' => $bundle_prefixes,
      'concepts' => $concepts,
      'manual' => array_values(array_intersect($manual, array_keys($concepts))),
      'id_getters' => $id_getters,
      'method_names' => $method_names,
      'bundles' => $bundles,
      'exclude' => $this->strings($settings['exclude'] ?? []),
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
   * @return array<class-string, string>
   *   The declaration type, keyed by name and sorted.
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

      /** @var class-string $name */
      $name = $ns[1] . '\\' . $match[2];
      $declarations[$name] = $match[1];
    }

    ksort($declarations);

    return $declarations;
  }

  /**
   * Lists the entity types whose namespaces hold bundle classes or traits.
   *
   * @param array<class-string, string> $declarations
   *   The declarations under the layer namespace.
   * @param string $namespace
   *   The root namespace.
   *
   * @return list<string>
   *   The entity type IDs, sorted.
   */
  protected function entityTypes(array $declarations, string $namespace): array {
    $entity_types = [];

    foreach ($declarations as $name => $type) {
      $sub = substr($name, strlen($namespace) + 1, max(0, (int) strrpos($name, '\\') - strlen($namespace) - 1));
      $is_bundle_class = $type === 'class' && $this->isBundleClass($name);
      $is_concept_trait = $type === 'trait' && str_ends_with($name, 'FieldTrait');

      if ($sub !== '' && !str_contains($sub, '\\') && ($is_bundle_class || $is_concept_trait)) {
        $entity_types[Naming::snake($sub)] = TRUE;
      }
    }

    $entity_types = array_map(strval(...), array_keys($entity_types));
    sort($entity_types);

    return $entity_types;
  }

  /**
   * Reads the accessors a class or trait declares itself.
   *
   * A setter names the 1 field it writes through set(), and a getter reading
   * the same field under another name is its ID getter. A setter that writes
   * several fields is hand-written, so it maps no field.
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
    $file = new \ReflectionClass($class)->getFileName();

    foreach (new \ReflectionClass($class)->getMethods() as $method) {
      if ($method->getDeclaringClass()->getName() !== $class || $method->getFileName() !== $file) {
        continue;
      }

      $base = substr($method->getName(), 3);

      if (str_starts_with($method->getName(), 'set')) {
        $writes = $this->fieldReadParser->writes($this->source($method));
        $setters += count($writes) === 1 ? [$writes[0] => $base] : [];
        continue;
      }

      foreach (str_starts_with($method->getName(), 'get') ? $this->fieldReadParser->parse($this->source($method)) : [] as $field_name) {
        $getters[$field_name][] = $base;
      }
    }

    $accessors = [];

    foreach ($setters as $field_name => $base) {
      $others = array_values(array_diff($getters[$field_name] ?? [], [$base]));
      $accessors[$field_name] = ['method' => $base, 'id_getter' => count($others) === 1 ? $others[0] : NULL];
    }

    return $accessors;
  }

  /**
   * Reads the source of a method.
   */
  protected function source(\ReflectionMethod $method): string {
    $lines = file((string) $method->getFileName()) ?: [];

    return implode('', array_slice($lines, (int) $method->getStartLine() - 1, (int) $method->getEndLine() - (int) $method->getStartLine() + 1));
  }

  /**
   * Reads a list of strings, treating anything else as empty.
   *
   * @return list<string>
   *   The strings.
   */
  protected function strings(mixed $value): array {
    return is_array($value) ? array_values(array_map(strval(...), array_filter($value, is_scalar(...)))) : [];
  }

  /**
   * Checks whether a class is a concrete class for 1 bundle.
   *
   * @param class-string $class
   *   The class.
   */
  protected function isBundleClass(string $class): bool {
    return defined($class . '::BUNDLE') && constant($class . '::BUNDLE') !== NULL && !new \ReflectionClass($class)->isAbstract();
  }

  /**
   * Checks whether a trait implements a concept interface.
   *
   * A concept trait sits in an entity type namespace, and its interface sits
   * either beside it or 1 level up for a shared concept.
   */
  protected function isConceptTrait(string $trait): bool {
    if (!str_ends_with($trait, 'FieldTrait')) {
      return FALSE;
    }

    $interface = substr($trait, (int) strrpos($trait, '\\') + 1, -strlen('Trait')) . 'Interface';
    $namespace = substr($trait, 0, (int) strrpos($trait, '\\'));

    return interface_exists($namespace . '\\' . $interface) || interface_exists(substr($namespace, 0, (int) strrpos($namespace, '\\')) . '\\' . $interface);
  }

  /**
   * Reads the bundle classes of a layer.
   *
   * @param array<class-string, string> $declarations
   *   The declarations under the layer namespace.
   * @param string $namespace
   *   The root namespace.
   * @param array<string, string> $by_namespace
   *   Entity type IDs, keyed by sub-namespace.
   *
   * @return array{list<string>, array<string, string>, array<string, list<string>>, array<string, array<string, array{method: string, id_getter: string|null}>>, array<class-string, bool>}
   *   The bundle prefixes, class names that differ from the derived name,
   *   hand-written traits, plain accessors by entity type, and whether each
   *   class registers itself with the #[Bundle] attribute.
   */
  protected function bundles(array $declarations, string $namespace, array $by_namespace): array {
    /** @var array<class-string, string> $classes */
    $classes = [];

    foreach ($declarations as $name => $type) {
      $sub = substr($name, strlen($namespace) + 1, (int) strrpos($name, '\\') - strlen($namespace) - 1);

      if ($type === 'class' && isset($by_namespace[$sub]) && $this->isBundleClass($name)) {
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
    $registrations = [];

    foreach ($classes as $name => $entity_type_id) {
      /** @var class-string $name */
      $short = substr($name, (int) strrpos($name, '\\') + 1);
      $bundle = (string) constant($name . '::BUNDLE');
      $key = $entity_type_id . '.' . $bundle;

      if (Naming::className($layer, $entity_type_id, $bundle) !== $short) {
        $class_names[$key] = $short;
      }

      $class_namespace = substr($name, 0, (int) strrpos($name, '\\'));

      foreach (class_uses($name) ?: [] as $trait) {
        if (!$this->isConceptTrait($trait)) {
          $traits[$key][] = substr($trait, 0, (int) strrpos($trait, '\\')) === $class_namespace ? substr($trait, (int) strrpos($trait, '\\') + 1) : $trait;
        }
      }

      $plain[$entity_type_id] = ($plain[$entity_type_id] ?? []) + $this->accessors($name);
      $registrations[$name] = new \ReflectionClass($name)->getAttributes(Bundle::class) !== [];
    }

    ksort($class_names);
    ksort($traits);

    return [$prefixes, $class_names, $traits, $plain, $registrations];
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
    }

    // A method name override applies to the field on every entity type, so a
    // field whose methods differ between entity types keeps its own prefix.
    foreach ($this->overrides($plain, $prefixes) as $field_name => $by_type) {
      if (count(array_unique($this->methodsOf($plain, $field_name))) > 1) {
        foreach (array_keys($by_type) as $entity_type_id) {
          $snake = Naming::snake($plain[$entity_type_id][$field_name]['method']);

          if (str_ends_with($field_name, '_' . $snake)) {
            $prefixes[$entity_type_id][] = substr($field_name, 0, -strlen($snake));
          }
        }
      }
    }

    foreach ($this->overrides($plain, $prefixes) as $field_name => $by_type) {
      $methods = array_unique($this->methodsOf($plain, $field_name));

      if (count($methods) > 1) {
        throw new PlanException([sprintf('Field %s has the methods %s on different entity types, which 1 plan cannot name. Rename the field on 1 entity type.', $field_name, implode(', ', $methods))]);
      }

      $method_names[$field_name] = (string) reset($by_type);
    }

    $prefixes = array_map(static function (array $list): array {
      $list = array_values(array_unique($list));
      sort($list);

      return $list;
    }, $prefixes);
    ksort($method_names);

    return [$prefixes, $method_names];
  }

  /**
   * Lists the plain methods the prefixes do not derive.
   *
   * @param array<string, array<string, array{method: string, id_getter: string|null}>> $plain
   *   Plain accessors by entity type and field name.
   * @param array<string, list<string>> $prefixes
   *   The prefixes by entity type.
   *
   * @return array<string, array<string, string>>
   *   The method names, keyed by field name and entity type ID.
   */
  protected function overrides(array $plain, array $prefixes): array {
    $overrides = [];

    foreach ($prefixes as $entity_type_id => $list) {
      $layer = new Layer('x', 'x', Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, [$entity_type_id => $list]);

      foreach ($plain[$entity_type_id] ?? [] as $field_name => $accessor) {
        if (Naming::methodName($layer, $entity_type_id, $field_name) !== $accessor['method']) {
          $overrides[$field_name][$entity_type_id] = $accessor['method'];
        }
      }
    }

    return $overrides;
  }

  /**
   * Lists the plain method names of a field on every entity type.
   *
   * @param array<string, array<string, array{method: string, id_getter: string|null}>> $plain
   *   Plain accessors by entity type and field name.
   * @param string $field_name
   *   The field name.
   *
   * @return list<string>
   *   The method names.
   */
  protected function methodsOf(array $plain, string $field_name): array {
    $methods = [];

    foreach ($plain as $accessors) {
      if (isset($accessors[$field_name])) {
        $methods[] = $accessors[$field_name]['method'];
      }
    }

    return $methods;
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
