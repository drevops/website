<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Fixtures;

use Drupal\bundle_class_generator\Analysis\ClassInspector;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;

/**
 * Builds class inspectors over the fixture root.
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

}
