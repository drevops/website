<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Fixtures;

use Drupal\bundle_class_generator\Analysis\ClassInspector;
use Drupal\bundle_class_generator\Manifest\ManifestRepository;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Extension\ModuleExtensionList;

/**
 * Builds class inspectors and manifest repositories over the fixture root.
 */
trait InspectorTrait {

  /**
   * Creates a bundle info service that returns fixed bundle definitions.
   *
   * @param array<string, array<string, array<string, mixed>>> $bundle_info
   *   The bundle definitions, keyed by entity type ID and bundle.
   */
  protected function createBundleInfo(array $bundle_info): EntityTypeBundleInfoInterface {
    $service = $this->createMock(EntityTypeBundleInfoInterface::class);
    $service->method('getAllBundleInfo')->willReturn($bundle_info);
    $service->method('getBundleInfo')->willReturnCallback(static fn(string $entity_type_id): array => $bundle_info[$entity_type_id] ?? []);

    return $service;
  }

  /**
   * Creates an inspector that treats the fixture core as core.
   *
   * @param array<string, array<string, array<string, mixed>>> $bundle_info
   *   The bundle definitions, keyed by entity type ID and bundle.
   */
  protected function createInspector(array $bundle_info = []): ClassInspector {
    FixtureRoot::register();

    return new ClassInspector($this->createBundleInfo($bundle_info), FixtureRoot::path());
  }

  /**
   * Creates a repository over the manifests of the fixture modules.
   *
   * The modules depend on each other in the order FixtureRoot lists them.
   */
  protected function createManifestRepository(): ManifestRepository {
    $extensions = [];
    $previous = [];

    foreach (FixtureRoot::MODULES as $module) {
      $extension = new TestExtension(FixtureRoot::path(), 'module', 'modules/custom/' . $module . '/' . $module . '.info.yml');
      $extension->requires = array_fill_keys($previous, TRUE);
      $extensions[$module] = $extension;
      $previous[] = $module;
    }

    $module_list = $this->createMock(ModuleExtensionList::class);
    $module_list->method('getList')->willReturn($extensions);

    return new ManifestRepository($module_list, FixtureRoot::path(), $this->createMock(TimeInterface::class));
  }

}
