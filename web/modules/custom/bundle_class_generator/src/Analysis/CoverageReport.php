<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Analysis;

use Drupal\bundle_class_generator\Manifest\ManifestRepository;
use Drupal\bundle_class_generator\Plan\Naming;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\bundle_class_generator\Registry\FieldRegistry;

/**
 * Reports which module covers each field of each bundle.
 */
final readonly class CoverageReport {

  public function __construct(
    protected ClassInspector $classInspector,
    protected ManifestRepository $manifestRepository,
  ) {}

  /**
   * Builds the coverage of every bundle in a registry.
   *
   * @param \Drupal\bundle_class_generator\Registry\FieldRegistry $registry
   *   The fields to check against.
   * @param list<string> $bundles
   *   Bundles to keep, or an empty list for every bundle.
   * @param list<string> $exclude
   *   Field names or patterns that need no accessor, in addition to the
   *   exclusions in the manifests.
   * @param list<string> $site_modules
   *   Modules whose stale accessors are errors.
   */
  public function build(FieldRegistry $registry, array $bundles, array $exclude, array $site_modules): CoverageResult {
    $exclude = [...$exclude, ...$this->layerExclusions()];
    $classes = $this->classInspector->bundleClasses(array_keys($registry->entityTypes()), $bundles);
    $rows = [];

    foreach ($registry->bundles() as $bundle) {
      if ($bundles !== [] && !in_array($bundle->name, $bundles, TRUE)) {
        continue;
      }

      $class = $classes[$bundle->entityType][$bundle->name] ?? '';
      $known = array_map(static fn(Field $field): string => $field->name, $registry->fields($bundle->entityType));
      $reads = [];

      foreach ($class === '' ? [] : $this->classInspector->accessors($class) as $accessor) {
        // A read counts when it names a field of the entity type, or a field_
        // name read on $this, so a deleted field still shows as stale while
        // base fields and fields of referenced entities do not.
        if (in_array($accessor->field, $known, TRUE) || ($accessor->direct && str_starts_with($accessor->field, 'field_'))) {
          $reads[$accessor->field][] = $accessor;
        }
      }

      $base = ['entity_type' => $bundle->entityType, 'bundle' => $bundle->name, 'class' => $class];

      foreach ($bundle->fields as $field_name) {
        $accessors = $reads[$field_name] ?? [];
        $status = match (TRUE) {
          $accessors !== [] => CoverageResult::COVERED,
          $this->matches($field_name, $exclude) => CoverageResult::EXCLUDED,
          default => CoverageResult::UNCOVERED,
        };
        $rows[] = $base + ['field' => $field_name, 'status' => $status] + $this->describe($accessors);
      }

      foreach (array_diff_key($reads, array_flip($bundle->fields)) as $field_name => $accessors) {
        $rows[] = $base + ['field' => (string) $field_name, 'status' => CoverageResult::STALE] + $this->describe($accessors);
      }
    }

    return new CoverageResult($rows, $site_modules);
  }

  /**
   * Renders a coverage result.
   *
   * @param \Drupal\bundle_class_generator\Analysis\CoverageResult $result
   *   The result.
   * @param string $format
   *   The output format: 'table', 'markdown' or 'json'.
   * @param list<string> $modules
   *   Modules to keep in the per-module section, or an empty list for all.
   * @param string $show
   *   Rows to keep in the combined section: 'all' or a status.
   */
  public function render(CoverageResult $result, string $format, array $modules = [], string $show = 'all'): string {
    $per_module = [];

    foreach ($result->rows as $row) {
      if ($row['status'] !== CoverageResult::COVERED) {
        continue;
      }

      foreach ($row['modules'] as $module) {
        if ($modules === [] || in_array($module, $modules, TRUE)) {
          $per_module[$module][$row['entity_type'] . '.' . $row['field']][] = $row['bundle'];
        }
      }
    }

    ksort($per_module);

    foreach ($per_module as &$fields) {
      ksort($fields);
    }

    unset($fields);
    $rows = array_values(array_filter($result->rows, static fn(array $row): bool => $show === 'all' || $row['status'] === $show));
    $totals = $result->totals();

    if ($format === 'json') {
      $data = ['modules' => $per_module, 'bundles' => $rows, 'totals' => $totals, 'failures' => $result->failures()];

      return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    $markdown = $format === 'markdown';
    $output = $markdown ? "## Coverage per module\n\n" : "Coverage per module\n\n";

    foreach ($per_module as $module => $fields) {
      $output .= ($markdown ? '### ' : '') . $module . "\n\n";
      $table = [];

      foreach ($fields as $field => $bundles) {
        $table[] = [$field, implode(', ', array_unique($bundles))];
      }

      $output .= TextTable::render(['Field', 'Bundles'], $table, $markdown) . "\n";
    }

    $output .= $markdown ? "## Coverage per bundle\n\n" : "Coverage per bundle\n\n";
    $output .= TextTable::render(['Bundle', 'Class', 'Field', 'Status', 'Accessors', 'Modules'], array_map(static fn(array $row): array => [
      $row['entity_type'] . '.' . $row['bundle'],
      $row['class'] === '' ? '(none)' : $row['class'],
      $row['field'],
      $row['status'],
      implode(', ', $row['accessors']),
      implode(', ', $row['modules']),
    ], $rows), $markdown);
    $output .= "\n" . implode(', ', array_map(static fn(string $status, int $count): string => sprintf('%d %s', $count, $status), array_keys($totals), $totals)) . ".\n";

    foreach ($result->failures() as $failure) {
      $output .= '[error] ' . $failure . "\n";
    }

    return $output;
  }

  /**
   * Describes the accessors of 1 field.
   *
   * @param list<\Drupal\bundle_class_generator\Analysis\AccessorInfo> $accessors
   *   The accessors.
   *
   * @return array{accessors: list<string>, modules: list<string>}
   *   The method names and the modules declaring them.
   */
  protected function describe(array $accessors): array {
    $methods = array_values(array_unique(array_map(static fn(AccessorInfo $accessor): string => $accessor->method . '()', $accessors)));
    $modules = array_values(array_unique(array_map(static fn(AccessorInfo $accessor): string => $accessor->module, $accessors)));
    sort($methods);
    sort($modules);

    return ['accessors' => $methods, 'modules' => $modules];
  }

  /**
   * Checks whether a field name matches any pattern.
   *
   * @param string $field_name
   *   The field name.
   * @param list<string> $patterns
   *   Field names or patterns with '*'.
   */
  protected function matches(string $field_name, array $patterns): bool {
    return Naming::matches($field_name, $patterns);
  }

  /**
   * Collects the exclusions in the manifests.
   *
   * @return list<string>
   *   The field names and patterns, or an empty list when a manifest is
   *   invalid.
   */
  protected function layerExclusions(): array {
    $exclude = [];

    try {
      $manifests = $this->manifestRepository->load();
    }
    catch (PlanException) {
      return [];
    }

    foreach ($manifests as $manifest) {
      if (is_array($manifest->plan['exclude'] ?? NULL)) {
        array_push($exclude, ...array_map(strval(...), $manifest->plan['exclude']));
      }
    }

    return $exclude;
  }

}
