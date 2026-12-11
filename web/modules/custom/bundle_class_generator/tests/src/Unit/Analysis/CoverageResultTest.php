<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Analysis;

use Drupal\bundle_class_generator\Analysis\CoverageResult;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the failures and totals of a coverage result.
 */
#[CoversClass(CoverageResult::class)]
#[Group('bundle_class_generator')]
class CoverageResultTest extends UnitTestCase {

  /**
   * Tests listing failures and counting rows per status.
   *
   * @param list<array{entity_type: string, bundle: string, class: string, field: string, status: string, accessors: list<string>, modules: list<string>}> $rows
   *   The rows.
   * @param list<string> $site_modules
   *   The site modules.
   * @param list<string> $expected_failures
   *   The expected failures.
   * @param array<string, int> $expected_totals
   *   The expected totals.
   */
  #[DataProvider('dataProviderFailuresAndTotals')]
  public function testFailuresAndTotals(array $rows, array $site_modules, array $expected_failures, array $expected_totals): void {
    // Act.
    $result = new CoverageResult($rows, $site_modules);

    // Assert.
    $this->assertSame($rows, $result->rows);
    $this->assertSame($site_modules, $result->siteModules);
    $this->assertSame($expected_failures, $result->failures());
    $this->assertSame($expected_totals, $result->totals());
  }

  /**
   * Data provider for testFailuresAndTotals.
   */
  public static function dataProviderFailuresAndTotals(): \Iterator {
    yield 'no rows' => [
      [],
      [],
      [],
      ['covered' => 0, 'uncovered' => 0, 'excluded' => 0, 'stale' => 0],
    ];
    yield 'every status, stale in a site module' => [
      [
        self::row('field_a', CoverageResult::COVERED, ['getA()'], ['upstream']),
        self::row('field_b', CoverageResult::UNCOVERED),
        self::row('field_c', CoverageResult::EXCLUDED),
        self::row('field_d', CoverageResult::STALE, ['getD()', 'setD()'], ['site']),
        self::row('field_e', CoverageResult::STALE, ['getE()'], ['upstream']),
      ],
      ['site'],
      [
        'node.page: field_b has no accessor.',
        'node.page: field_d is read by getD(), setD(), but the bundle does not carry it.',
      ],
      ['covered' => 1, 'uncovered' => 1, 'excluded' => 1, 'stale' => 2],
    ];
    yield 'stale outside site modules is no failure' => [
      [self::row('field_e', CoverageResult::STALE, ['getE()'], ['upstream'])],
      [],
      [],
      ['covered' => 0, 'uncovered' => 0, 'excluded' => 0, 'stale' => 1],
    ];
  }

  /**
   * Builds a coverage row of the 'node.page' bundle.
   *
   * @param string $field
   *   The field name.
   * @param string $status
   *   The status.
   * @param list<string> $accessors
   *   The accessor names.
   * @param list<string> $modules
   *   The modules declaring them.
   *
   * @return array<string, mixed>
   *   The row.
   */
  protected static function row(string $field, string $status, array $accessors = [], array $modules = []): array {
    return ['entity_type' => 'node', 'bundle' => 'page', 'class' => 'Page', 'field' => $field, 'status' => $status, 'accessors' => $accessors, 'modules' => $modules];
  }

}
