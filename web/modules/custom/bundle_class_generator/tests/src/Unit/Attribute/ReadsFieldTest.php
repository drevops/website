<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Attribute;

use Drupal\bcg_fixture_site\Entity\Node\Story;
use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\FixtureRoot;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the attribute naming the field a method reads.
 */
#[CoversClass(ReadsField::class)]
#[Group('bundle_class_generator')]
class ReadsFieldTest extends UnitTestCase {

  /**
   * Tests instantiating the attribute from a method declaration.
   */
  #[DataProvider('dataProviderInstance')]
  public function testInstance(string $method, string $expected): void {
    // Prepare.
    FixtureRoot::register();
    $attributes = new \ReflectionMethod(Story::class, $method)->getAttributes(ReadsField::class);

    // Act.
    $instance = $attributes[0]->newInstance();

    // Assert.
    $this->assertCount(1, $attributes);
    $this->assertSame($expected, $instance->fieldName);
  }

  /**
   * Data provider for testInstance.
   */
  public static function dataProviderInstance(): \Iterator {
    yield 'positional argument' => ['getReadingTime', 'field_fxs_reading_time'];
    yield 'named argument' => ['setReadingTime', 'field_fxs_reading_time'];
  }

  /**
   * Tests that the attribute targets methods only.
   */
  public function testTarget(): void {
    $attribute = new \ReflectionClass(ReadsField::class)->getAttributes(\Attribute::class)[0]->newInstance();

    $this->assertSame(\Attribute::TARGET_METHOD, $attribute->flags);
    $this->assertSame('field_x', new ReadsField('field_x')->fieldName);
  }

}
