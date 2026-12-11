<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Analysis;

/**
 * The field coverage of a set of bundles.
 */
final class CoverageResult {

  /**
   * A field with at least 1 accessor.
   */
  public const string COVERED = 'covered';

  /**
   * A field with no accessor.
   */
  public const string UNCOVERED = 'uncovered';

  /**
   * A field excluded from coverage.
   */
  public const string EXCLUDED = 'excluded';

  /**
   * An accessor reading a field the bundle does not carry.
   */
  public const string STALE = 'stale';

  /**
   * Constructs the result.
   *
   * @param list<array{entity_type: string, bundle: string, class: string, field: string, status: string, accessors: list<string>, modules: list<string>}> $rows
   *   1 row per field of each bundle, then 1 per stale field.
   * @param list<string> $siteModules
   *   Modules whose stale accessors are errors.
   */
  public function __construct(
    public readonly array $rows,
    public readonly array $siteModules,
  ) {}

  /**
   * Lists the problems that fail a strict check.
   *
   * @return list<string>
   *   1 message per uncovered field and per stale accessor in a site module.
   */
  public function failures(): array {
    $failures = [];

    foreach ($this->rows as $row) {
      $key = $row['entity_type'] . '.' . $row['bundle'] . ': ' . $row['field'];

      if ($row['status'] === self::UNCOVERED) {
        $failures[] = $key . ' has no accessor.';
      }

      if ($row['status'] === self::STALE && array_intersect($row['modules'], $this->siteModules) !== []) {
        $failures[] = $key . ' is read by ' . implode(', ', $row['accessors']) . ', but the bundle does not carry it.';
      }
    }

    return $failures;
  }

  /**
   * Counts rows per status.
   *
   * @return array<string, int>
   *   The counts, keyed by status.
   */
  public function totals(): array {
    $totals = array_fill_keys([self::COVERED, self::UNCOVERED, self::EXCLUDED, self::STALE], 0);

    foreach ($this->rows as $row) {
      $totals[$row['status']]++;
    }

    return $totals;
  }

}
