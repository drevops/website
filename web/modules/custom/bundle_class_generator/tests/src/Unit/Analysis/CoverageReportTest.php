<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Analysis;

use BcgCore\CoreEntity;
use BcgCore\CoreEntityInterface;
use Drupal\bcg_fixture_site\Entity\Node\Story as SiteStory;
use Drupal\bcg_fixture_upstream\Entity\Node\LandingPage;
use Drupal\bundle_class_generator\Analysis\CoverageReport;
use Drupal\bundle_class_generator\Analysis\CoverageResult;
use Drupal\bundle_class_generator\Manifest\Manifest;
use Drupal\bundle_class_generator\Manifest\ManifestRepository;
use Drupal\bundle_class_generator\Registry\Bundle;
use Drupal\bundle_class_generator\Registry\EntityTypeInfo;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\bundle_class_generator\Registry\FieldRegistry;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\InspectorTrait;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\TestExtension;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests reporting which module covers each field of each bundle.
 */
#[CoversClass(CoverageReport::class)]
#[Group('bundle_class_generator')]
class CoverageReportTest extends UnitTestCase {

  use InspectorTrait;

  /**
   * The fields of each fixture bundle.
   */
  protected const array BUNDLE_FIELDS = [
    'fx_home' => ['field_fx_hero'],
    'fx_plain' => ['field_fx_body'],
    'fx_story' => [
      'field_fx_author_name',
      'field_fx_meta_tags',
      'field_fx_subtitle',
      'field_fx_tags',
      'field_fx_uncovered',
      'field_fxs_cli_note',
      'field_fxs_label',
    ],
  ];

  /**
   * Tests building the coverage of every bundle in a registry.
   *
   * @param list<string> $bundles
   *   The bundles to keep.
   * @param list<string> $expected_rows
   *   The expected rows as 'bundle|field|status|accessors|modules'.
   * @param list<string> $expected_failures
   *   The expected failures.
   */
  #[DataProvider('dataProviderBuild')]
  public function testBuild(array $bundles, array $expected_rows, array $expected_failures): void {
    // Act.
    $result = $this->createReport()->build($this->createRegistry(), $bundles, ['field_fxs_cli_*', 'field_fx_subtitle'], ['bcg_fixture_site']);

    // Assert.
    $this->assertSame($expected_rows, array_map(self::describe(...), $result->rows));
    $this->assertSame($expected_failures, $result->failures());
    $this->assertSame(['bcg_fixture_site'], $result->siteModules);
  }

  /**
   * Data provider for testBuild.
   */
  public static function dataProviderBuild(): \Iterator {
    $upstream = 'bcg_fixture_upstream';
    $site = 'bcg_fixture_site';

    yield 'every bundle' => [
      [],
      [
        'node.fx_home|' . LandingPage::class . '|field_fx_hero|covered|getHero(), setHero()|' . $upstream,
        'node.fx_plain||field_fx_body|uncovered||',
        'node.fx_story|' . SiteStory::class . '|field_fx_author_name|covered|getAuthorName(), setAuthorName()|' . $upstream,
        'node.fx_story|' . SiteStory::class . '|field_fx_meta_tags|excluded||',
        'node.fx_story|' . SiteStory::class . '|field_fx_subtitle|covered|getSubtitle(), setSubtitle()|' . $upstream,
        'node.fx_story|' . SiteStory::class . '|field_fx_tags|covered|getTagIds(), getTags(), setTags()|' . $upstream,
        'node.fx_story|' . SiteStory::class . '|field_fx_uncovered|uncovered||',
        'node.fx_story|' . SiteStory::class . '|field_fxs_cli_note|excluded||',
        'node.fx_story|' . SiteStory::class . '|field_fxs_label|covered|getStoryLabel()|' . $site,
        'node.fx_story|' . SiteStory::class . '|field_fx_title_text|stale|getHeadline(), setHeadline()|' . $upstream,
        'node.fx_story|' . SiteStory::class . '|field_fxs_reading_time|stale|getReadingTime(), setReadingTime()|' . $site,
      ],
      [
        'node.fx_plain: field_fx_body has no accessor.',
        'node.fx_story: field_fx_uncovered has no accessor.',
        'node.fx_story: field_fxs_reading_time is read by getReadingTime(), setReadingTime(), but the bundle does not carry it.',
      ],
    ];
    yield 'bundle filter' => [
      ['fx_home'],
      ['node.fx_home|' . LandingPage::class . '|field_fx_hero|covered|getHero(), setHero()|' . $upstream],
      [],
    ];
  }

  /**
   * Tests rendering a result as a text table.
   */
  public function testRenderTable(): void {
    // Prepare.
    $report = $this->createReport();
    $result = $report->build($this->createRegistry(), [], ['field_fxs_cli_*'], ['bcg_fixture_site']);

    // Act.
    $output = $report->render($result, 'table');

    // Assert.
    $this->assertStringStartsWith("Coverage per module\n\nbcg_fixture_site\n\nField                 Bundles\n--------------------  --------\nnode.field_fxs_label  fx_story\n\nbcg_fixture_upstream\n\n", $output);
    $this->assertStringContainsString("node.field_fx_hero         fx_home\n", $output);
    $this->assertStringContainsString("\nCoverage per bundle\n\nBundle", $output);
    $this->assertMatchesRegularExpression('/^node\.fx_plain +\(none\) +field_fx_body +uncovered$/m', $output);
    $this->assertMatchesRegularExpression('/^node\.fx_story +' . preg_quote(SiteStory::class, '/') . ' +field_fxs_reading_time +stale +getReadingTime\(\), setReadingTime\(\) +bcg_fixture_site$/m', $output);
    $this->assertStringContainsString("\n5 covered, 2 uncovered, 2 excluded, 2 stale.\n", $output);
    $this->assertStringEndsWith("[error] node.fx_plain: field_fx_body has no accessor.\n[error] node.fx_story: field_fx_uncovered has no accessor.\n[error] node.fx_story: field_fxs_reading_time is read by getReadingTime(), setReadingTime(), but the bundle does not carry it.\n", $output);
    $this->assertStringNotContainsString('## ', $output);
  }

  /**
   * Tests rendering a result as Markdown, filtered by module and status.
   *
   * @param list<string> $modules
   *   The modules to keep in the per-module section.
   * @param string $show
   *   The rows to keep in the combined section.
   * @param list<string> $present
   *   Strings the output contains.
   * @param list<string> $absent
   *   Strings the output does not contain.
   */
  #[DataProvider('dataProviderRenderMarkdown')]
  public function testRenderMarkdown(array $modules, string $show, array $present, array $absent): void {
    // Prepare.
    $report = $this->createReport();
    $result = $report->build($this->createRegistry(), [], ['field_fxs_cli_*'], []);

    // Act.
    $output = $report->render($result, 'markdown', $modules, $show);

    // Assert.
    $this->assertStringStartsWith("## Coverage per module\n\n", $output);
    $this->assertStringContainsString("## Coverage per bundle\n\n| Bundle | Class | Field | Status | Accessors | Modules |\n|---|---|---|---|---|---|\n", $output);
    $this->assertStringContainsString("\n5 covered, 2 uncovered, 2 excluded, 2 stale.\n", $output);

    foreach ($present as $string) {
      $this->assertStringContainsString($string, $output);
    }

    foreach ($absent as $string) {
      $this->assertStringNotContainsString($string, $output);
    }
  }

  /**
   * Data provider for testRenderMarkdown.
   */
  public static function dataProviderRenderMarkdown(): \Iterator {
    yield 'every module and row' => [
      [],
      'all',
      [
        "### bcg_fixture_site\n\n| Field | Bundles |\n|---|---|\n| node.field_fxs_label | fx_story |\n",
        "### bcg_fixture_upstream\n\n",
        '| node.fx_plain | (none) | field_fx_body | uncovered |  |  |',
        '| field_fx_hero | covered |',
        "[error] node.fx_plain: field_fx_body has no accessor.\n",
      ],
      ['[error] node.fx_story: field_fxs_reading_time'],
    ];
    yield 'module filter' => [
      ['bcg_fixture_site'],
      'all',
      ['### bcg_fixture_site', '| field_fx_hero | covered |'],
      ['### bcg_fixture_upstream'],
    ];
    yield 'stale rows only' => [
      [],
      CoverageResult::STALE,
      ['| field_fx_title_text | stale |', '| field_fxs_reading_time | stale |', '### bcg_fixture_upstream'],
      ['| field_fx_hero | covered |', '| field_fx_body | uncovered |'],
    ];
  }

  /**
   * Tests rendering a result as JSON.
   */
  public function testRenderJson(): void {
    // Prepare.
    $report = $this->createReport();
    $result = $report->build($this->createRegistry(), [], ['field_fxs_cli_*'], ['bcg_fixture_site']);

    // Act.
    $output = $report->render($result, 'json', ['bcg_fixture_upstream'], CoverageResult::UNCOVERED);
    $data = json_decode($output, TRUE);

    // Assert.
    $this->assertStringEndsWith("}\n", $output);
    $this->assertStringContainsString('"class": "Drupal\\\\bcg_fixture_site\\\\Entity\\\\Node\\\\Story"', $report->render($result, 'json'));
    $this->assertIsArray($data);
    $this->assertSame(['modules', 'bundles', 'totals', 'failures'], array_keys($data));
    $this->assertSame([
      'bcg_fixture_upstream' => [
        'node.field_fx_author_name' => ['fx_story'],
        'node.field_fx_hero' => ['fx_home'],
        'node.field_fx_subtitle' => ['fx_story'],
        'node.field_fx_tags' => ['fx_story'],
      ],
    ], $data['modules']);
    $this->assertSame(['field_fx_body', 'field_fx_uncovered'], array_column($data['bundles'], 'field'));
    $this->assertSame(['covered' => 5, 'uncovered' => 2, 'excluded' => 2, 'stale' => 2], $data['totals']);
    $this->assertCount(3, $data['failures']);
  }

  /**
   * Tests an invalid manifest adds no exclusions.
   */
  public function testBuildWithInvalidManifest(): void {
    // Act.
    $result = $this->createReport(['site' => "format: 2\n"])->build($this->createRegistry(), ['fx_story'], [], []);

    // Assert.
    $statuses = array_column($result->rows, 'status', 'field');
    $this->assertSame(CoverageResult::UNCOVERED, $statuses['field_fx_meta_tags']);
  }

  /**
   * Creates the report over the fixture classes and manifests.
   *
   * @param array<string, string>|null $manifests
   *   The YAML of each manifest, keyed by module directory, or NULL for the
   *   default manifests.
   */
  protected function createReport(?array $manifests = NULL): CoverageReport {
    $inspector = $this->createInspector([
      'node' => [
        'fx_home' => ['label' => '[TEST] Home', 'class' => LandingPage::class],
        'fx_plain' => ['label' => '[TEST] Plain'],
        'fx_story' => ['label' => '[TEST] Story', 'class' => SiteStory::class],
      ],
    ]);

    return new CoverageReport($inspector, $this->createManifests($manifests ?? [
      'upstream' => "format: 1\nplan:\n  exclude: field_fx_body\n",
      'site' => "format: 1\nplan:\n  exclude: ['field_fx_meta_*']\n",
    ]));
  }

  /**
   * Creates a repository over manifest files in a virtual directory.
   *
   * @param array<string, string> $manifests
   *   The YAML of each manifest, keyed by module directory, upstream first.
   */
  protected function createManifests(array $manifests): ManifestRepository {
    vfsStream::setup('root', NULL, array_map(static fn(string $yaml): array => [Manifest::FILENAME => $yaml], $manifests));
    $extensions = [];
    $previous = [];

    foreach (array_keys($manifests) as $directory) {
      $extension = new TestExtension('vfs://root', 'module', $directory . '/' . $directory . '.info.yml');
      $extension->requires = array_fill_keys($previous, TRUE);
      $extensions[$directory] = $extension;
      $previous[] = $directory;
    }

    $module_list = $this->createMock(ModuleExtensionList::class);
    $module_list->method('getList')->willReturn($extensions);

    return new ManifestRepository($module_list, 'vfs://root', $this->createMock(TimeInterface::class));
  }

  /**
   * Creates the registry of the fixture bundles.
   */
  protected function createRegistry(): FieldRegistry {
    $entity_type = new EntityTypeInfo('node', 'Node', CoreEntity::class, 'content item', 'content type', 'node.type', CoreEntityInterface::class);
    $bundles = [];
    $carried = [];

    foreach (self::BUNDLE_FIELDS as $bundle => $field_names) {
      $bundles[] = new Bundle('node', $bundle, '[TEST] ' . $bundle, $field_names);

      foreach ($field_names as $field_name) {
        $carried[$field_name][] = $bundle;
      }
    }

    $fields = [];

    foreach ($carried as $field_name => $bundle_names) {
      $fields[] = new Field('node', (string) $field_name, '[TEST] ' . $field_name, 'string', 1, NULL, NULL, $bundle_names);
    }

    return new FieldRegistry([$entity_type], $bundles, $fields);
  }

  /**
   * Describes a coverage row as 1 string.
   *
   * @param array<string, mixed> $row
   *   The row.
   */
  protected static function describe(array $row): string {
    return implode('|', [$row['entity_type'] . '.' . $row['bundle'], $row['class'], $row['field'], $row['status'], implode(', ', $row['accessors']), implode(', ', $row['modules'])]);
  }

}
