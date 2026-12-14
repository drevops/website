<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Plan;

use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the layer description.
 */
#[CoversClass(Layer::class)]
#[Group('bundle_class_generator')]
class LayerTest extends UnitTestCase {

  /**
   * Tests the optional settings default to empty.
   */
  public function testDefaults(): void {
    // Act.
    $layer = new Layer('site_entity', 'Drupal\\site_entity\\Entity', Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, ['node' => []]);

    // Assert.
    $this->assertSame([], $layer->bundlePrefixes);
    $this->assertSame([], $layer->concepts);
    $this->assertSame([], $layer->manual);
    $this->assertSame([], $layer->idGetters);
    $this->assertSame([], $layer->methodNames);
    $this->assertSame([], $layer->traits);
    $this->assertSame([], $layer->classNames);
    $this->assertSame([], $layer->exclude);
  }

  /**
   * Tests whether a field is excluded from accessors.
   *
   * @param list<string> $exclude
   *   The exclusion patterns.
   * @param string $field_name
   *   The field name.
   * @param bool $expected
   *   Whether the field is expected to be excluded.
   */
  #[DataProvider('dataProviderExcludes')]
  public function testExcludes(array $exclude, string $field_name, bool $expected): void {
    // Prepare.
    $layer = new Layer('site_entity', 'Drupal\\site_entity\\Entity', Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, ['node' => []], exclude: $exclude);

    // Act.
    $excluded = $layer->excludes($field_name);

    // Assert.
    $this->assertSame($expected, $excluded);
  }

  /**
   * Data provider for testExcludes.
   */
  public static function dataProviderExcludes(): \Iterator {
    yield 'no patterns' => [[], 'field_title', FALSE];
    yield 'exact name' => [['field_title'], 'field_title', TRUE];
    yield 'exact name not matching' => [['field_title'], 'field_title_long', FALSE];
    yield 'trailing wildcard' => [['field_c_*'], 'field_c_body', TRUE];
    yield 'trailing wildcard not matching' => [['field_c_*'], 'field_body', FALSE];
    yield 'leading wildcard' => [['*_legacy'], 'field_title_legacy', TRUE];
    yield 'inner wildcard' => [['field_*_old'], 'field_banner_old', TRUE];
    yield 'single character wildcard' => [['field_?'], 'field_a', TRUE];
    yield 'single character wildcard not matching' => [['field_?'], 'field_ab', FALSE];
    yield 'second pattern matches' => [['field_x', 'field_c_*'], 'field_c_body', TRUE];
    yield 'no pattern matches' => [['field_x', 'field_c_*'], 'body', FALSE];
  }

}
