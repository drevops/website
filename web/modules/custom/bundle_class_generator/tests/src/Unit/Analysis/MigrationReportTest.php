<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Analysis;

use Drupal\bcg_fixture_legacy\Entity\Node\LegacyEvent;
use Drupal\bcg_fixture_legacy\Entity\Node\LegacyStory;
use Drupal\bcg_fixture_site\Entity\Node\Story as SiteStory;
use Drupal\bcg_fixture_upstream\Entity\Node\LandingPage;
use Drupal\bcg_fixture_upstream\Entity\Node\Story;
use Drupal\bundle_class_generator\Analysis\ClassInspector;
use Drupal\bundle_class_generator\Analysis\MigrationReport;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\FixtureRoot;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\InspectorTrait;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests comparing hand-written bundle classes with generated ones.
 */
#[CoversClass(MigrationReport::class)]
#[Group('bundle_class_generator')]
class MigrationReportTest extends UnitTestCase {

  use InspectorTrait;

  /**
   * Tests the entry of a hand-written class a generated class replaces.
   */
  public function testBuildEntry(): void {
    // Prepare.
    $report = $this->createReport(['fx_story' => LegacyStory::class, 'fx_home' => LandingPage::class, 'fx_event' => LegacyEvent::class]);
    $presenter = 'modules/custom/bcg_fixture_legacy/src/LegacyStoryPresenter.php';
    $none = NULL;

    // Act.
    $entries = $report->build('bcg_fixture_upstream', ['node'], []);

    // Assert.
    $this->assertSame([
      [
        'bundle' => 'node.fx_story',
        'existing' => LegacyStory::class,
        'module' => 'bcg_fixture_legacy',
        'generated' => Story::class,
        'methods' => [
          ['method' => 'getIntro', 'fields' => ['field_fx_teaser'], 'replacement' => $none],
          ['method' => 'getLabels', 'fields' => ['field_fx_tags'], 'replacement' => $none],
          ['method' => 'getSubtitle', 'fields' => ['field_fx_subtitle'], 'replacement' => 'getSubtitle'],
          ['method' => 'getSummaryLine', 'fields' => [], 'replacement' => $none],
          ['method' => 'getTags', 'fields' => ['field_fx_categories'], 'replacement' => $none],
          ['method' => 'getTeaser', 'fields' => ['field_fx_teaser'], 'replacement' => $none],
          ['method' => 'getWriter', 'fields' => ['field_fx_author_name'], 'replacement' => 'getAuthorName'],
          ['method' => 'hasFeatured', 'fields' => ['field_fx_featured'], 'replacement' => $none],
          ['method' => 'setWriter', 'fields' => ['field_fx_author_name'], 'replacement' => 'setAuthorName'],
        ],
        'collisions' => [
          sprintf('getLabels() reads field_fx_tags, which getTagIds(), getTags() all read in %s. Pick the replacement by hand.', Story::class),
          sprintf('getTags() reads field_fx_categories in %s but field_fx_tags in %s.', LegacyStory::class, Story::class),
        ],
        'call_sites' => [
          $presenter . ":23: 'summary' => \$story->getSummaryLine(),",
          $presenter . ":24: 'featured' => \$story->hasFeatured(),",
          $presenter . ':7: use Drupal\bcg_fixture_legacy\Entity\Node\LegacyStory;',
        ],
      ],
    ], $entries);
  }

  /**
   * Tests bundles that need no migration.
   *
   * @param array<string, string> $classes
   *   The class each node bundle loads as.
   * @param string $module
   *   The module holding the generated classes.
   * @param list<string> $bundles
   *   The bundles to keep.
   * @param list<string> $expected
   *   The expected entries as 'bundle: existing -> generated'.
   */
  #[DataProvider('dataProviderBuildEntries')]
  public function testBuildEntries(array $classes, string $module, array $bundles, array $expected): void {
    $entries = $this->createReport($classes)->build($module, ['node'], $bundles);

    $this->assertSame($expected, array_map(static fn(array $entry): string => $entry['bundle'] . ': ' . $entry['existing'] . ' -> ' . $entry['generated'], $entries));
  }

  /**
   * Data provider for testBuildEntries.
   */
  public static function dataProviderBuildEntries(): \Iterator {
    yield 'existing class is the generated class' => [['fx_story' => Story::class, 'fx_home' => LandingPage::class], 'bcg_fixture_upstream', [], []];
    yield 'existing class extends the generated class' => [['fx_story' => SiteStory::class], 'bcg_fixture_upstream', [], []];
    yield 'existing class is another generated class' => [['fx_home' => Story::class], 'bcg_fixture_upstream', [], []];
    yield 'no generated class for the bundle' => [['fx_event' => LegacyEvent::class], 'bcg_fixture_upstream', [], []];
    yield 'bundle filter' => [['fx_story' => LegacyStory::class, 'fx_home' => LegacyEvent::class], 'bcg_fixture_upstream', ['fx_home'], ['node.fx_home: ' . LegacyEvent::class . ' -> ' . LandingPage::class]];
    yield 'override module' => [['fx_story' => LegacyStory::class], 'bcg_fixture_site', [], ['node.fx_story: ' . LegacyStory::class . ' -> ' . SiteStory::class]];
  }

  /**
   * Tests a generated class with no core ancestor replaces nothing.
   */
  public function testBuildWithoutCoreAncestor(): void {
    // Prepare.
    FixtureRoot::register();
    $inspector = new ClassInspector($this->createBundleInfo(['node' => ['fx_story' => ['class' => LegacyStory::class]]]), '/[TEST] elsewhere');
    $report = new MigrationReport($inspector, $this->createManifestRepository(), FixtureRoot::path());

    // Act.
    $entries = $report->build('bcg_fixture_upstream', [], []);

    // Assert.
    $this->assertSame([], $entries);
  }

  /**
   * Tests a module whose manifest records no bundle class.
   */
  public function testBuildWithoutGeneratedClasses(): void {
    // Prepare.
    $report = $this->createReport(['fx_story' => LegacyStory::class]);

    // Assert.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Module bcg_fixture_ids contains no generated bundle classes.');

    // Act.
    $report->build('bcg_fixture_ids', ['node'], []);
  }

  /**
   * Tests a module without a manifest.
   */
  public function testBuildWithoutManifest(): void {
    // Prepare.
    $report = $this->createReport(['fx_story' => LegacyStory::class]);

    // Assert.
    $this->expectException(PlanException::class);

    // Act.
    $report->build('bcg_fixture_legacy', ['node'], []);
  }

  /**
   * Tests rendering entries.
   *
   * @param list<array<string, mixed>> $entries
   *   The entries.
   * @param string $format
   *   The format.
   * @param string $expected
   *   The expected output.
   */
  #[DataProvider('dataProviderRender')]
  public function testRender(array $entries, string $format, string $expected): void {
    $this->assertSame($expected, $this->createReport([])->render($entries, $format));
  }

  /**
   * Data provider for testRender.
   */
  public static function dataProviderRender(): \Iterator {
    $entry = [
      'bundle' => 'node.page',
      'existing' => 'Drupal\legacy\Page',
      'module' => 'legacy',
      'generated' => 'Drupal\generated\Page',
      'methods' => [
        ['method' => 'getA', 'fields' => ['field_a', 'field_b'], 'replacement' => 'getA'],
        ['method' => 'build', 'fields' => [], 'replacement' => NULL],
      ],
      'collisions' => ['[TEST] collision'],
      'call_sites' => ['[TEST] call site'],
    ];
    $quiet = ['collisions' => [], 'call_sites' => [], 'bundle' => 'node.article'] + $entry;
    $none = '(none: move to a feature module)';

    yield 'table' => [
      [$entry, $quiet],
      'table',
      "node.page: Drupal\\legacy\\Page (legacy) -> Drupal\\generated\\Page\n\n"
        . 'Method   Fields            Replacement' . "\n"
        . str_repeat('-', 7) . '  ' . str_repeat('-', 16) . '  ' . str_repeat('-', 32) . "\n"
        . 'getA()   field_a, field_b  getA()' . "\n"
        . 'build()' . str_repeat(' ', 20) . $none . "\n"
        . "[collision] [TEST] collision\n[call site] [TEST] call site\n\n"
        . "node.article: Drupal\\legacy\\Page (legacy) -> Drupal\\generated\\Page\n\n"
        . 'Method   Fields            Replacement' . "\n"
        . str_repeat('-', 7) . '  ' . str_repeat('-', 16) . '  ' . str_repeat('-', 32) . "\n"
        . 'getA()   field_a, field_b  getA()' . "\n"
        . 'build()' . str_repeat(' ', 20) . $none . "\n\n",
    ];
    yield 'markdown' => [
      [$entry],
      'markdown',
      "## node.page: Drupal\\legacy\\Page (legacy) -> Drupal\\generated\\Page\n\n"
        . "| Method | Fields | Replacement |\n|---|---|---|\n"
        . "| getA() | field_a, field_b | getA() |\n"
        . '| build() |  | ' . $none . " |\n"
        . "[collision] [TEST] collision\n[call site] [TEST] call site\n\n",
    ];
    yield 'json' => [[$quiet], 'json', json_encode([$quiet], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"];
    yield 'json, no entries' => [[], 'json', "[]\n"];
    yield 'table, no entries' => [[], 'table', "No bundle is claimed by a class other than the generated one.\n"];
    yield 'markdown, no entries' => [[], 'markdown', "No bundle is claimed by a class other than the generated one.\n"];
  }

  /**
   * Tests rendering a built entry.
   */
  public function testRenderBuiltEntry(): void {
    // Prepare.
    $report = $this->createReport(['fx_story' => LegacyStory::class]);
    $entries = $report->build('bcg_fixture_upstream', ['node'], []);

    // Act.
    $output = $report->render($entries, 'table');

    // Assert.
    $this->assertStringStartsWith('node.fx_story: ' . LegacyStory::class . ' (bcg_fixture_legacy) -> ' . Story::class . "\n\n", $output);
    $this->assertMatchesRegularExpression('/^getWriter\(\) +field_fx_author_name +getAuthorName\(\)$/m', $output);
    $this->assertMatchesRegularExpression('/^getSummaryLine\(\) +\(none: move to a feature module\)$/m', $output);
    $this->assertStringContainsString("\n[collision] getTags() reads field_fx_categories in ", $output);
    $this->assertStringContainsString("\n[call site] modules/custom/bcg_fixture_legacy/src/LegacyStoryPresenter.php:7: use ", $output);
  }

  /**
   * Tests the custom sources are read once and skip node_modules.
   */
  public function testSourceFilesAreReadOnce(): void {
    // Prepare.
    $report = $this->createReport([]);
    $method = new \ReflectionMethod(MigrationReport::class, 'sourceFiles');

    // Act.
    $first = $method->invoke($report);
    $second = $method->invoke($report);

    // Assert.
    $this->assertNotEmpty($first);
    $this->assertSame($first, $second);
    $this->assertSame([], array_filter(array_keys($first), static fn(int|string $path): bool => str_contains((string) $path, '/node_modules/')));
  }

  /**
   * Creates the report over the fixture root.
   *
   * @param array<string, string> $classes
   *   The class each node bundle loads as, keyed by bundle.
   */
  protected function createReport(array $classes): MigrationReport {
    $bundle_info = ['node' => array_map(static fn(string $class): array => ['label' => '[TEST] Bundle', 'class' => $class], $classes)];

    return new MigrationReport($this->createInspector($bundle_info), $this->createManifestRepository(), FixtureRoot::path());
  }

}
