<?php

declare(strict_types=1);

namespace Drupal\Tests\do_package\Unit\Hook;

use Drupal\do_package\Entity\Media\Package;
use Drupal\do_package\Hook\EntityBundleInfoAlterHook;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the assignment of the package bundle class.
 */
#[CoversClass(EntityBundleInfoAlterHook::class)]
#[Group('do_package')]
class EntityBundleInfoAlterHookTest extends UnitTestCase {

  /**
   * Tests the class is set only when the package media type is installed.
   */
  #[DataProvider('dataProviderAlter')]
  public function testAlter(array $bundles, array $expected): void {
    new EntityBundleInfoAlterHook()->alter($bundles);

    $this->assertSame($expected, $bundles);
  }

  /**
   * Data provider for testAlter.
   */
  public static function dataProviderAlter(): \Iterator {
    yield 'installed' => [
      ['media' => [Package::BUNDLE => ['label' => 'Package']]],
      ['media' => [Package::BUNDLE => ['label' => 'Package', 'class' => Package::class]]],
    ];
    yield 'not installed' => [['media' => []], ['media' => []]];
  }

}
