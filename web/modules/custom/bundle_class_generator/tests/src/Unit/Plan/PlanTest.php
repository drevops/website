<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Plan;

use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\Plan;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the plan.
 */
#[CoversClass(Plan::class)]
#[Group('bundle_class_generator')]
class PlanTest extends UnitTestCase {

  /**
   * Tests finding a layer by module.
   */
  #[DataProvider('dataProviderLayer')]
  public function testLayer(string $module, string $expected_namespace): void {
    // Prepare.
    $plan = $this->plan();

    // Act.
    $layer = $plan->layer($module);

    // Assert.
    $this->assertSame($module, $layer->module);
    $this->assertSame($expected_namespace, $layer->namespace);
  }

  /**
   * Data provider for testLayer.
   */
  public static function dataProviderLayer(): \Iterator {
    yield 'first layer' => ['upstream_entity', 'Drupal\\upstream_entity\\Entity'];
    yield 'last layer' => ['site_entity', 'Drupal\\site_entity\\Entity'];
  }

  /**
   * Tests a module without a layer.
   */
  public function testLayerMissing(): void {
    // Prepare.
    $plan = $this->plan();

    // Assert.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The plan has no layer for module other_entity.');

    // Act.
    $plan->layer('other_entity');
  }

  /**
   * Creates a plan of 2 layers.
   */
  protected function plan(): Plan {
    return new Plan('concept_trait', [
      new Layer('upstream_entity', 'Drupal\\upstream_entity\\Entity', Layer::SOURCE_DIR, 'config/upstream', Layer::REGISTRATION_FILL_IN, ['node' => []]),
      new Layer('site_entity', 'Drupal\\site_entity\\Entity', Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, ['node' => []]),
    ]);
  }

}
