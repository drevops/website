<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit;

use Drupal\bundle_class_generator\Generator\Generator;
use Drupal\bundle_class_generator\Manifest\ManifestRepository;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Plan\PlanExporter;
use Drupal\bundle_class_generator\PlanRunner;
use Drupal\bundle_class_generator\Registry\EntityTypeResolverInterface;
use Drupal\bundle_class_generator\Registry\FieldSourceInterface;
use Drupal\bundle_class_generator\Registry\RegistryFactory;
use Drupal\bundle_class_generator\Scheme\ConceptTraitScheme;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the plans of a project whose modules hold no manifest.
 */
#[CoversClass(PlanRunner::class)]
#[Group('bundle_class_generator')]
class PlanRunnerTest extends UnitTestCase {

  /**
   * Tests building plans without manifests.
   *
   * @param list<string> $modules
   *   The modules whose chains to plan.
   * @param string $message
   *   The expected error.
   */
  #[DataProvider('dataProviderPlansWithoutManifests')]
  public function testPlansWithoutManifests(array $modules, string $message): void {
    // Assert.
    $this->expectException(PlanException::class);
    $this->expectExceptionMessage($message);

    // Act.
    $this->createRunner()->plans($modules);
  }

  /**
   * Data provider for testPlansWithoutManifests.
   */
  public static function dataProviderPlansWithoutManifests(): \Iterator {
    yield 'every chain' => [[], 'No module has a bundle_class_generator.manifest.yml. Run "drush bcg:export MODULE" to create one.'];
    yield 'a named module' => [['site_entity'], 'Module site_entity has no bundle_class_generator.manifest.yml.'];
  }

  /**
   * Tests a check without manifests fails instead of reporting no changes.
   */
  public function testCompareWithoutManifests(): void {
    // Assert.
    $this->expectException(PlanException::class);
    $this->expectExceptionMessage('No module has a bundle_class_generator.manifest.yml. Run "drush bcg:export MODULE" to create one.');

    // Act.
    $this->createRunner()->compare();
  }

  /**
   * Creates a runner over a project whose modules hold no manifest.
   */
  protected function createRunner(): PlanRunner {
    $module_list = $this->createMock(ModuleExtensionList::class);
    $module_list->method('getList')->willReturn([]);
    $registry_factory = new RegistryFactory($this->createMock(EntityTypeResolverInterface::class), $this->createMock(FieldSourceInterface::class), '/[TEST] root');
    $repository = new ManifestRepository($module_list, '/[TEST] root', $this->createMock(TimeInterface::class));

    return new PlanRunner($module_list, $registry_factory, new PlanExporter(), new Generator(), new ConceptTraitScheme(), $repository, '/[TEST] root');
  }

}
