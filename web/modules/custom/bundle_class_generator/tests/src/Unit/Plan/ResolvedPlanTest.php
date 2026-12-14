<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Plan;

use Drupal\bundle_class_generator\Plan\Accessor;
use Drupal\bundle_class_generator\Plan\Concept;
use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Plan\ResolvedBundle;
use Drupal\bundle_class_generator\Plan\ResolvedConcept;
use Drupal\bundle_class_generator\Plan\ResolvedLayer;
use Drupal\bundle_class_generator\Registry\Bundle;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\bundle_class_generator\Registry\FieldRegistry;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the resolved plan value objects and the plan exception.
 */
#[CoversClass(Accessor::class)]
#[CoversClass(ResolvedConcept::class)]
#[CoversClass(ResolvedBundle::class)]
#[CoversClass(ResolvedLayer::class)]
#[CoversClass(PlanException::class)]
#[Group('bundle_class_generator')]
class ResolvedPlanTest extends UnitTestCase {

  /**
   * Tests an accessor keeps its field, method, kind and ID getter.
   */
  #[DataProvider('dataProviderAccessor')]
  public function testAccessor(?string $id_getter): void {
    // Prepare.
    $field = new Field('node', 'field_tags', '[TEST] Tags', 'entity_reference', -1, 'taxonomy_term', NULL, ['page']);

    // Act.
    $accessor = $id_getter === NULL ? new Accessor($field, 'Tags', 'entities') : new Accessor($field, 'Tags', 'entities', $id_getter);

    // Assert.
    $this->assertSame($field, $accessor->field);
    $this->assertSame('Tags', $accessor->method);
    $this->assertSame('entities', $accessor->kind);
    $this->assertSame($id_getter, $accessor->idGetter);
  }

  /**
   * Data provider for testAccessor.
   */
  public static function dataProviderAccessor(): \Iterator {
    yield 'without ID getter' => [NULL];
    yield 'with ID getter' => ['TagIds'];
  }

  /**
   * Tests the resolved concept, bundle and layer keep their parts.
   */
  public function testResolved(): void {
    // Prepare.
    $field = new Field('node', 'field_title', '[TEST] Title', 'string', 1, NULL, NULL, ['page']);
    $accessor = new Accessor($field, 'Title', 'string');
    $concept = new Concept('Heading', Concept::SHARED, '[TEST] heading', ['Title' => ['node' => 'field_title']]);
    $bundle = new Bundle('node', 'page', '[TEST] Page', ['field_title']);
    $layer = new Layer('site_entity', 'Drupal\\site_entity\\Entity', Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, ['node' => []]);
    $registry = new FieldRegistry([], [], []);

    // Act.
    $resolved_concept = new ResolvedConcept($concept, 'site_entity', TRUE, ['node' => [$accessor]]);
    $parent = new ResolvedBundle('upstream_entity', $bundle, 'Page', NULL, [], [], []);
    $resolved_bundle = new ResolvedBundle('site_entity', $bundle, 'Page', $parent, [$resolved_concept], [$accessor], ['Drupal\\site_entity\\PageTrait']);
    $resolved_layer = new ResolvedLayer($layer, $registry, ['Heading' => $resolved_concept], [$resolved_bundle]);

    // Assert.
    $this->assertSame($concept, $resolved_concept->concept);
    $this->assertSame('site_entity', $resolved_concept->module);
    $this->assertTrue($resolved_concept->manual);
    $this->assertSame(['node' => [$accessor]], $resolved_concept->accessors);
    $this->assertNull($parent->parent);
    $this->assertSame('site_entity', $resolved_bundle->module);
    $this->assertSame($bundle, $resolved_bundle->bundle);
    $this->assertSame('Page', $resolved_bundle->className);
    $this->assertSame($parent, $resolved_bundle->parent);
    $this->assertSame([$resolved_concept], $resolved_bundle->concepts);
    $this->assertSame([$accessor], $resolved_bundle->plain);
    $this->assertSame(['Drupal\\site_entity\\PageTrait'], $resolved_bundle->traits);
    $this->assertSame($layer, $resolved_layer->layer);
    $this->assertSame($registry, $resolved_layer->registry);
    $this->assertSame(['Heading' => $resolved_concept], $resolved_layer->concepts);
    $this->assertSame([$resolved_bundle], $resolved_layer->bundles);
  }

  /**
   * Tests the plan exception lists every error in its message.
   *
   * @param list<string> $errors
   *   The errors.
   * @param string $expected
   *   The expected message.
   */
  #[DataProvider('dataProviderPlanException')]
  public function testPlanException(array $errors, string $expected): void {
    // Act.
    $exception = new PlanException($errors);

    // Assert.
    $this->assertInstanceOf(\RuntimeException::class, $exception);
    $this->assertSame($errors, $exception->errors);
    $this->assertSame($expected, $exception->getMessage());
  }

  /**
   * Data provider for testPlanException.
   */
  public static function dataProviderPlanException(): \Iterator {
    yield 'no errors' => [[], ''];
    yield 'single error' => [['[TEST] First.'], '[TEST] First.'];
    yield 'several errors' => [['[TEST] First.', '[TEST] Second.'], "[TEST] First.\n[TEST] Second."];
  }

}
