<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Manifest;

use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Manifest\Manifest;
use Drupal\bundle_class_generator\Manifest\ManifestRepository;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Plan\PlanLoader;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\TestExtension;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests finding, reading and writing the manifests of a project.
 */
#[CoversClass(ManifestRepository::class)]
#[CoversClass(Manifest::class)]
#[Group('bundle_class_generator')]
class ManifestRepositoryTest extends UnitTestCase {

  /**
   * A record of 1 generated file.
   */
  protected const array FILES = ['src/A.php' => ['hash' => 'abc', 'members' => ['method a' => 'def']]];

  /**
   * Tests reading manifests in dependency order.
   */
  public function testLoad(): void {
    // Prepare.
    $this->setUpModules(['upstream' => self::valid(), 'site' => self::valid(), 'other' => NULL]);
    $repository = $this->repository(['site' => ['upstream'], 'other' => [], 'upstream' => []]);

    // Act.
    $manifests = $repository->load();

    // Assert.
    $this->assertSame(['upstream', 'site'], array_keys($manifests));
    $this->assertSame('vfs://root/modules/upstream', $manifests['upstream']->directory);
    $this->assertSame(self::FILES, $manifests['upstream']->files);
    $this->assertSame('2026-01-01T00:00:00Z', $manifests['upstream']->generatedAt);
    $this->assertTrue($manifests['site']->trusted);
  }

  /**
   * Tests that manifests are read once until they are reset.
   */
  public function testLoadCached(): void {
    // Prepare.
    $this->setUpModules(['upstream' => self::valid()]);
    $list = $this->createMock(ModuleExtensionList::class);
    $list->expects($this->exactly(4))->method('getList')->willReturn(self::extensions(['upstream' => []]));
    $repository = new ManifestRepository($list, 'vfs://root', $this->createMock(TimeInterface::class));

    // Act.
    $first = $repository->load();
    $second = $repository->load();
    $repository->reset();
    $third = $repository->load();

    // Assert.
    $this->assertSame($first, $second);
    $this->assertEquals($first, $third);
  }

  /**
   * Tests a project without manifests.
   */
  public function testLoadNone(): void {
    // Prepare.
    $this->setUpModules(['upstream' => NULL]);

    // Act.
    $manifests = $this->repository(['upstream' => []])->load();

    // Assert.
    $this->assertSame([], $manifests);
  }

  /**
   * Tests that every invalid manifest is reported at once.
   */
  public function testLoadInvalid(): void {
    // Prepare.
    $this->setUpModules(['upstream' => "format: [\n", 'site' => "format: 2\nplan: {  }\n"]);
    $repository = $this->repository(['upstream' => [], 'site' => ['upstream']]);

    // Act.
    try {
      $repository->load();
      $this->fail('Invalid manifests were read.');
    }
    catch (PlanException $exception) {
      // Assert.
      $this->assertCount(2, $exception->errors);
      $this->assertStringStartsWith('upstream/bundle_class_generator.manifest.yml is not valid YAML: ', $exception->errors[0]);
      $this->assertSame('site/bundle_class_generator.manifest.yml has format 2. This generator reads format 1.', $exception->errors[1]);
    }
  }

  /**
   * Tests unrelated layers form separate chains.
   */
  public function testLoadChains(): void {
    // Prepare.
    $this->setUpModules(['upstream' => self::valid(), 'site' => self::valid(), 'standalone' => self::valid()]);
    $repository = $this->repository(['upstream' => [], 'site' => ['upstream'], 'standalone' => []]);

    // Act.
    $manifests = $repository->load();
    $chains = $repository->chains();

    // Assert.
    $this->assertSame(['standalone', 'upstream', 'site'], array_keys($manifests));
    $this->assertSame([['standalone'], ['upstream', 'site']], array_map(array_keys(...), $chains));
  }

  /**
   * Tests 2 layers on the same upstream that do not depend on each other.
   */
  public function testLoadUnordered(): void {
    // Prepare.
    $this->setUpModules(['upstream' => self::valid(), 'site_a' => self::valid(), 'site_b' => self::valid()]);
    $repository = $this->repository(['upstream' => [], 'site_a' => ['upstream'], 'site_b' => ['upstream']]);

    // Assert.
    $this->expectException(PlanException::class);
    $this->expectExceptionMessage('Modules site_a and site_b both have a manifest and share a layer, but neither depends on the other. Add a dependency so the layers have 1 order.');

    // Act.
    $repository->load();
  }

  /**
   * Tests splitting manifests that were not read from disk into chains.
   */
  public function testArrange(): void {
    // Prepare.
    $repository = $this->repository(['site' => ['upstream', 'other'], 'upstream' => []]);
    $manifests = ['site' => new Manifest('site', '/site', []), 'upstream' => new Manifest('upstream', '/upstream', []), 'unknown' => new Manifest('unknown', '/unknown', [])];

    // Act.
    $chains = $repository->arrange($manifests);

    // Assert.
    $this->assertSame([['unknown'], ['upstream', 'site']], array_map(array_keys(...), $chains));
    $this->assertSame($manifests['site'], $chains[1]['site']);
  }

  /**
   * Tests reading 1 module's manifest.
   */
  public function testGet(): void {
    // Prepare.
    $this->setUpModules(['upstream' => self::valid()]);
    $repository = $this->repository(['upstream' => []]);

    // Act.
    $manifest = $repository->get('upstream');

    // Assert.
    $this->assertSame('upstream', $manifest->module);
    $this->expectException(PlanException::class);
    $this->expectExceptionMessage('Module site has no bundle_class_generator.manifest.yml. Run "drush bcg:export site" to create one.');
    $repository->get('site');
  }

  /**
   * Tests building the plan of several manifests.
   */
  public function testPlan(): void {
    // Prepare.
    $repository = $this->repository([]);
    $manifests = [
      'upstream' => new Manifest('upstream', '/upstream', self::plan()),
      'site' => new Manifest('site', '/site', self::plan()),
    ];

    // Act.
    $plan = $repository->plan($manifests);

    // Assert.
    $this->assertSame('concept_trait', $plan->scheme);
    $this->assertSame(['upstream', 'site'], array_map(static fn(Layer $layer): string => $layer->module, $plan->layers));
  }

  /**
   * Tests manifests that hold no single plan.
   */
  #[DataProvider('dataProviderPlanInvalid')]
  public function testPlanInvalid(array $plans, string $message): void {
    // Prepare.
    $manifests = [];

    foreach ($plans as $module => $plan) {
      $manifests[$module] = new Manifest($module, '/' . $module, $plan);
    }

    // Assert.
    $this->expectException(PlanException::class);
    $this->expectExceptionMessage($message);

    // Act.
    $this->repository([])->plan($manifests);
  }

  /**
   * Data provider for testPlanInvalid.
   */
  public static function dataProviderPlanInvalid(): \Iterator {
    yield 'no manifest' => [[], 'No module has a bundle_class_generator.manifest.yml. Run "drush bcg:export MODULE" to create one.'];
    yield 'different schemes' => [['upstream' => self::plan(), 'site' => ['scheme' => 'other'] + self::plan()], 'The manifests name different schemes: concept_trait, other. Use 1 scheme for every layer.'];
  }

  /**
   * Tests building a manifest and when its date changes.
   */
  public function testBuild(): void {
    // Prepare.
    $plan = new PlanLoader()->fromArray(['scheme' => 'concept_trait', 'layers' => [['module' => 'upstream', 'source' => 'site', 'entity_types' => ['node' => []]]]]);
    $first = $this->repository([], 86400)->build('upstream', '/upstream', $plan, ['src/B.php' => self::FILES['src/A.php']] + self::FILES, NULL);
    $repository = $this->repository([], 172800);

    // Act.
    $same = $repository->build('upstream', '/upstream', $plan, self::FILES + ['src/B.php' => self::FILES['src/A.php']], $first);
    $changed = $repository->build('upstream', '/upstream', $plan, self::FILES, $first);
    $untrusted = $repository->build('upstream', '/upstream', $plan, $first->files, new Manifest('upstream', '/upstream', $first->plan, $first->files, '2000-01-01T00:00:00Z', FALSE));
    $other = $repository->build('other', '/other', $plan, [], NULL);

    // Assert.
    $this->assertSame(['scheme' => 'concept_trait', 'source' => 'site', 'registration' => 'attribute', 'entity_types' => ['node' => []]], $first->plan);
    $this->assertSame(['src/A.php', 'src/B.php'], array_keys($first->files));
    $this->assertSame('1970-01-02T00:00:00Z', $first->generatedAt);
    $this->assertSame('1970-01-02T00:00:00Z', $same->generatedAt);
    $this->assertSame('1970-01-03T00:00:00Z', $changed->generatedAt);
    $this->assertSame('1970-01-03T00:00:00Z', $untrusted->generatedAt);
    $this->assertSame(['scheme' => 'concept_trait'], $other->plan);
  }

  /**
   * Tests that an encoded manifest decodes to the same manifest.
   */
  public function testEncodeDecode(): void {
    // Prepare.
    $repository = $this->repository([]);
    $manifest = new Manifest('upstream', '/upstream', self::plan(), self::FILES, '2026-01-01T00:00:00Z');

    // Act.
    $decoded = $repository->decode('upstream', '/upstream', $repository->encode($manifest));

    // Assert.
    $this->assertEquals($manifest, $decoded);
  }

  /**
   * Tests the checksum of the record.
   */
  #[DataProvider('dataProviderDecodeChecksum')]
  public function testDecodeChecksum(array $data, bool $trusted, array $files, ?string $generated_at): void {
    // Act.
    $manifest = $this->repository([])->decode('upstream', '/upstream', Yaml::encode($data));

    // Assert.
    $this->assertSame($trusted, $manifest->trusted);
    $this->assertSame($files, $manifest->files);
    $this->assertSame($generated_at, $manifest->generatedAt);
  }

  /**
   * Data provider for testDecodeChecksum.
   */
  public static function dataProviderDecodeChecksum(): \Iterator {
    $base = ['format' => 1, 'generated_at' => '2026-01-01T00:00:00Z', 'plan' => self::plan()];

    yield 'matching' => [$base + ['files' => self::FILES, 'checksum' => ManifestRepository::checksum(self::FILES)], TRUE, self::FILES, '2026-01-01T00:00:00Z'];
    yield 'edited record' => [$base + ['files' => self::FILES, 'checksum' => 'wrong'], FALSE, self::FILES, '2026-01-01T00:00:00Z'];
    yield 'no checksum' => [$base + ['files' => self::FILES], FALSE, self::FILES, '2026-01-01T00:00:00Z'];
    yield 'new manifest with a plan only' => [$base, TRUE, [], '2026-01-01T00:00:00Z'];
    yield 'no files' => [['generated_at' => 5] + $base + ['checksum' => ManifestRepository::checksum([])], TRUE, [], NULL];
    yield 'no members' => [$base + ['files' => ['src/A.php' => ['hash' => 'abc']], 'checksum' => ManifestRepository::checksum(['src/A.php' => ['hash' => 'abc', 'members' => []]])], TRUE, ['src/A.php' => ['hash' => 'abc', 'members' => []]], '2026-01-01T00:00:00Z'];
  }

  /**
   * Tests manifests with the wrong structure.
   */
  #[DataProvider('dataProviderDecodeInvalid')]
  public function testDecodeInvalid(string $yaml, array $errors): void {
    // Act.
    try {
      $this->repository([])->decode('upstream', '/upstream', $yaml);
      $this->fail('An invalid manifest was decoded.');
    }
    catch (PlanException $exception) {
      // Assert.
      $this->assertSame($errors, $exception->errors);
    }
  }

  /**
   * Data provider for testDecodeInvalid.
   */
  public static function dataProviderDecodeInvalid(): \Iterator {
    $label = 'upstream/bundle_class_generator.manifest.yml';

    yield 'not a mapping' => ['text', [$label . ' has format none. This generator reads format 1.', $label . ' has no "plan" mapping.']];
    yield 'list format' => ["format: [1]\nplan: {  }\n", [$label . ' has format none. This generator reads format 1.']];
    yield 'wrong format' => ["format: 2\nplan: {  }\n", [$label . ' has format 2. This generator reads format 1.']];
    yield 'plan not a mapping' => ["format: 1\nplan: text\n", [$label . ' has no "plan" mapping.']];
    yield 'bad records' => [
      Yaml::encode(['format' => 1, 'plan' => [], 'files' => ['a.php' => 'text', 'b.php' => ['members' => []], 'c.php' => ['hash' => 'abc', 'members' => 'text']]]),
      [
        $label . ' records a.php without a "hash" string and a "members" mapping.',
        $label . ' records b.php without a "hash" string and a "members" mapping.',
        $label . ' records c.php without a "hash" string and a "members" mapping.',
      ],
    ];
  }

  /**
   * Tests checking whether a manifest records a file.
   */
  #[DataProvider('dataProviderIsRecorded')]
  public function testIsRecorded(string $file, bool $expected): void {
    // Prepare.
    $this->setUpModules(['upstream' => self::valid()]);
    $repository = $this->repository(['upstream' => []]);

    // Act.
    $recorded = $repository->isRecorded($file);

    // Assert.
    $this->assertSame($expected, $recorded);
  }

  /**
   * Data provider for testIsRecorded.
   */
  public static function dataProviderIsRecorded(): \Iterator {
    yield 'recorded' => ['vfs://root/modules/upstream/src/A.php', TRUE];
    yield 'not recorded' => ['vfs://root/modules/upstream/src/B.php', FALSE];
    yield 'other module' => ['vfs://root/modules/site/src/A.php', FALSE];
  }

  /**
   * Tests that the checksum ignores the order of the files.
   */
  public function testChecksum(): void {
    // Prepare.
    $files = self::FILES + ['src/B.php' => ['hash' => 'b', 'members' => []]];

    // Act.
    $checksum = ManifestRepository::checksum($files);
    $reversed = ManifestRepository::checksum(array_reverse($files));

    // Assert.
    $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $checksum);
    $this->assertSame($checksum, $reversed);
  }

  /**
   * Creates module directories, each with an optional manifest.
   *
   * @param array<string, string|null> $manifests
   *   The manifest YAML, or NULL for none, keyed by module.
   */
  protected function setUpModules(array $manifests): void {
    $modules = [];

    foreach ($manifests as $module => $yaml) {
      $modules[$module] = $yaml === NULL ? [$module . '.info.yml' => ''] : [$module . '.info.yml' => '', Manifest::FILENAME => $yaml];
    }

    vfsStream::setup('root', NULL, ['modules' => $modules]);
  }

  /**
   * Creates a repository over mocked modules.
   *
   * @param array<string, list<string>> $modules
   *   The modules each module depends on, keyed by module.
   * @param int $time
   *   The current time.
   */
  protected function repository(array $modules, int $time = 0): ManifestRepository {
    $list = $this->createMock(ModuleExtensionList::class);
    $list->method('getList')->willReturn(self::extensions($modules));
    $clock = $this->createMock(TimeInterface::class);
    $clock->method('getCurrentTime')->willReturn($time);

    return new ManifestRepository($list, 'vfs://root', $clock);
  }

  /**
   * Creates module extensions.
   *
   * @param array<string, list<string>> $modules
   *   The modules each module depends on, keyed by module.
   *
   * @return array<string, \Drupal\Core\Extension\Extension>
   *   The extensions, keyed by module.
   */
  protected static function extensions(array $modules): array {
    $extensions = [];

    foreach ($modules as $module => $requires) {
      $extensions[$module] = new TestExtension('vfs://root', 'module', 'modules/' . $module . '/' . $module . '.info.yml');
      $extensions[$module]->requires = array_fill_keys($requires, TRUE);
    }

    return $extensions;
  }

  /**
   * Gets a valid layer plan.
   *
   * @return array<string, mixed>
   *   The plan, with the scheme.
   */
  protected static function plan(): array {
    return ['scheme' => 'concept_trait', 'source' => 'site', 'entity_types' => ['node' => []]];
  }

  /**
   * Gets a valid manifest.
   */
  protected static function valid(): string {
    return Yaml::encode([
      'format' => 1,
      'generated_at' => '2026-01-01T00:00:00Z',
      'plan' => self::plan(),
      'files' => self::FILES,
      'checksum' => ManifestRepository::checksum(self::FILES),
    ]);
  }

}
