<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Analysis;

use Drupal\bundle_class_generator\Generator\Generator;

/**
 * Compares hand-written bundle classes with generated ones before a cut-over.
 *
 * A bundle is listed when a module holds a generated class for it but core
 * still loads another class that does not extend it.
 */
final class MigrationReport {

  /**
   * The directories searched for call sites, relative to the Drupal root.
   */
  private const array CALL_SITE_DIRECTORIES = ['modules/custom', 'themes/custom'];

  /**
   * The lines of each custom source file, read once per report.
   *
   * @var array<string, list<string>>|null
   */
  protected ?array $sources = NULL;

  public function __construct(
    protected readonly ClassInspector $classInspector,
    protected readonly string $root,
  ) {}

  /**
   * Builds the report of a module holding generated classes.
   *
   * @param string $module
   *   The module.
   * @param string $path
   *   The module directory.
   * @param list<string> $entity_type_ids
   *   Entity types to keep, or an empty list for every entity type.
   * @param list<string> $bundles
   *   Bundles to keep, or an empty list for every bundle.
   *
   * @return list<array<string, mixed>>
   *   1 entry per bundle an existing class still claims.
   *
   * @throws \InvalidArgumentException
   *   When the module contains no generated bundle classes.
   */
  public function build(string $module, string $path, array $entity_type_ids, array $bundles): array {
    $this->sources = NULL;
    $generated = $this->generatedClasses($path);

    if ($generated === []) {
      throw new \InvalidArgumentException(sprintf('Module %s contains no generated bundle classes.', $module));
    }

    $by_bundle = [];

    foreach ($generated as $class) {
      $by_bundle[(string) constant($class . '::BUNDLE')][] = $class;
    }

    $entries = [];
    $effective = $this->classInspector->bundleClasses($entity_type_ids, $bundles);

    foreach ($effective as $entity_type_id => $classes) {
      foreach ($classes as $bundle => $existing) {
        $replacement = $this->replacementFor($by_bundle[$bundle] ?? [], $existing);

        if ($replacement === NULL) {
          continue;
        }

        $entries[] = $this->entry($entity_type_id . '.' . $bundle, $existing, $replacement);
      }
    }

    return $entries;
  }

  /**
   * Renders the report.
   *
   * @param list<array<string, mixed>> $entries
   *   The entries.
   * @param string $format
   *   The output format: 'table', 'markdown' or 'json'.
   */
  public function render(array $entries, string $format): string {
    if ($format === 'json') {
      return json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    if ($entries === []) {
      return "No bundle is claimed by a class other than the generated one.\n";
    }

    $markdown = $format === 'markdown';
    $output = '';

    foreach ($entries as $entry) {
      $output .= ($markdown ? '## ' : '') . sprintf("%s: %s (%s) -> %s\n\n", $entry['bundle'], $entry['existing'], $entry['module'], $entry['generated']);
      $rows = [];

      foreach ($entry['methods'] as $method) {
        $replacement = $method['replacement'] === NULL ? '(none: move to a feature module)' : $method['replacement'] . '()';
        $rows[] = [$method['method'] . '()', implode(', ', $method['fields']), $replacement];
      }

      $output .= TextTable::render(['Method', 'Fields', 'Replacement'], $rows, $markdown);

      foreach ($entry['collisions'] as $collision) {
        $output .= '[collision] ' . $collision . "\n";
      }

      foreach ($entry['call_sites'] as $call_site) {
        $output .= '[call site] ' . $call_site . "\n";
      }

      $output .= "\n";
    }

    return $output;
  }

  /**
   * Picks the generated class that should replace an existing class.
   *
   * @param list<class-string> $candidates
   *   The generated classes for the bundle.
   * @param class-string $existing
   *   The class core loads.
   *
   * @return class-string|null
   *   The generated class, or NULL when the existing class is generated or
   *   already extends it.
   */
  protected function replacementFor(array $candidates, string $existing): ?string {
    foreach ($candidates as $candidate) {
      $same_type = is_a($existing, $this->coreClass($candidate), TRUE);

      if ($same_type && $existing !== $candidate && !is_a($existing, $candidate, TRUE) && !$this->classInspector->isGenerated($existing)) {
        return $candidate;
      }
    }

    return NULL;
  }

  /**
   * Describes 1 bundle's existing class against its replacement.
   *
   * @param string $bundle
   *   The bundle key.
   * @param class-string $existing
   *   The class core loads.
   * @param class-string $generated
   *   The generated class.
   *
   * @return array<string, mixed>
   *   The entry.
   */
  protected function entry(string $bundle, string $existing, string $generated): array {
    $generated_reads = [];

    foreach ($this->classInspector->accessors($generated) as $accessor) {
      $generated_reads[$accessor->method][] = $accessor->field;
    }

    $existing_reads = [];

    foreach ($this->classInspector->accessors($existing) as $accessor) {
      if (!$this->classInspector->isGenerated($accessor->declarer)) {
        $existing_reads[$accessor->method][] = $accessor->field;
      }
    }

    $declared = array_filter(new \ReflectionClass($existing)->getMethods(\ReflectionMethod::IS_PUBLIC), fn(\ReflectionMethod $method): bool => $this->classInspector->isInspected($method->getDeclaringClass()->getName()) && !$this->classInspector->isGenerated($method->getDeclaringClass()->getName()) && !$method->isConstructor());
    $methods = [];
    $collisions = [];
    $unreplaced = [];

    foreach ($declared as $method) {
      $name = $method->getName();
      $fields = $existing_reads[$name] ?? [];
      $replacement = $this->replacement($name, $fields, $generated_reads);
      $methods[] = ['method' => $name, 'fields' => $fields, 'replacement' => $replacement];

      if (isset($generated_reads[$name]) && $fields !== [] && array_diff($fields, $generated_reads[$name]) !== []) {
        $collisions[] = sprintf('%s() reads %s in %s but %s in %s.', $name, implode(', ', $fields), $existing, implode(', ', $generated_reads[$name]), $generated);
      }

      // A caller of a method that keeps its name works after the cut-over.
      if ($replacement !== $name) {
        $unreplaced[] = $name;
      }
    }

    usort($methods, static fn(array $a, array $b): int => $a['method'] <=> $b['method']);
    sort($collisions);

    return [
      'bundle' => $bundle,
      'existing' => $existing,
      'module' => ClassInspector::moduleOf($existing),
      'generated' => $generated,
      'methods' => $methods,
      'collisions' => $collisions,
      'call_sites' => $this->callSites($existing, $unreplaced),
    ];
  }

  /**
   * Finds the generated method that replaces an existing one.
   *
   * @param string $name
   *   The existing method name.
   * @param list<string> $fields
   *   The fields it reads.
   * @param array<string, list<string>> $generated_reads
   *   The fields each generated method reads, keyed by method name.
   */
  protected function replacement(string $name, array $fields, array $generated_reads): ?string {
    if ($fields === []) {
      return NULL;
    }

    if (isset($generated_reads[$name]) && array_diff($fields, $generated_reads[$name]) === []) {
      return $name;
    }

    $verb = str_starts_with($name, 'set') ? 'set' : 'get';

    foreach ($generated_reads as $method => $generated_fields) {
      if (str_starts_with($method, $verb) && count($fields) === 1 && in_array($fields[0], $generated_fields, TRUE)) {
        return $method;
      }
    }

    return NULL;
  }

  /**
   * Reads the PHP sources of custom code once per report.
   *
   * @return array<string, list<string>>
   *   The lines of each file, keyed by path.
   */
  protected function sourceFiles(): array {
    if ($this->sources !== NULL) {
      return $this->sources;
    }

    $this->sources = [];

    foreach (self::CALL_SITE_DIRECTORIES as $directory) {
      if (!is_dir($this->root . '/' . $directory)) {
        continue;
      }

      $filter = new \RecursiveCallbackFilterIterator(new \RecursiveDirectoryIterator($this->root . '/' . $directory, \FilesystemIterator::SKIP_DOTS), static fn(\SplFileInfo $file): bool => $file->isDir() ? $file->getFilename() !== 'node_modules' : preg_match('/\.(php|module|inc|theme|install)$/', $file->getFilename()) === 1);

      foreach (new \RecursiveIteratorIterator($filter) as $file) {
        $this->sources[(string) $file->getPathname()] = file((string) $file->getPathname()) ?: [];
      }
    }

    ksort($this->sources);

    return $this->sources;
  }

  /**
   * Lists the places in custom code that use a class or its methods.
   *
   * @param class-string $class
   *   The class.
   * @param list<string> $methods
   *   Method names whose calls to report.
   *
   * @return list<string>
   *   Locations as 'path:line: code', relative to the Drupal root.
   */
  protected function callSites(string $class, array $methods): array {
    $own = (string) new \ReflectionClass($class)->getFileName();
    $patterns = ['/' . preg_quote($class, '/') . '\b/'];

    foreach ($methods as $method) {
      $patterns[] = '/->' . preg_quote($method, '/') . '\(/';
    }

    $sites = [];

    foreach ($this->sourceFiles() as $path => $lines) {
      if ($path === $own) {
        continue;
      }

      foreach ($lines as $number => $line) {
        foreach ($patterns as $pattern) {
          if (preg_match($pattern, $line) === 1) {
            $sites[] = sprintf('%s:%d: %s', substr($path, strlen($this->root) + 1), $number + 1, trim($line));
            break;
          }
        }
      }
    }

    sort($sites);

    return $sites;
  }

  /**
   * Lists the generated bundle classes under a module directory.
   *
   * @return list<class-string>
   *   The classes that carry the marker and a BUNDLE constant.
   */
  protected function generatedClasses(string $path): array {
    $classes = [];

    if (!is_dir($path . '/src')) {
      return [];
    }

    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path . '/src', \FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
      $content = (string) file_get_contents((string) $file->getPathname());

      if (Generator::isGenerated($content) && preg_match('/^namespace ([^;]+);/m', $content, $namespace) && preg_match('/^class (\w+)/m', $content, $match)) {
        $class = $namespace[1] . '\\' . $match[1];

        if (class_exists($class) && defined($class . '::BUNDLE') && constant($class . '::BUNDLE') !== NULL) {
          $classes[] = $class;
        }
      }
    }

    sort($classes);

    return $classes;
  }

  /**
   * Finds the nearest core ancestor of a class.
   *
   * @param class-string $class
   *   The class.
   *
   * @return class-string
   *   The first parent class that is not inspected code.
   */
  protected function coreClass(string $class): string {
    foreach (class_parents($class) ?: [] as $parent) {
      if (!$this->classInspector->isInspected($parent)) {
        return $parent;
      }
    }

    return $class;
  }

}
