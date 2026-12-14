<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Manifest;

use Drupal\bundle_class_generator\Manifest\Manifest;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the plan and record of 1 module's layer.
 */
#[CoversClass(Manifest::class)]
#[Group('bundle_class_generator')]
class ManifestTest extends UnitTestCase {

  /**
   * Tests the path, the scheme and the layer.
   */
  public function testAccessors(): void {
    // Prepare.
    $manifest = new Manifest('ct', '/app/modules/ct', ['scheme' => 'other', 'source' => 'site']);

    // Act.
    $path = $manifest->path();
    $scheme = $manifest->scheme();
    $layer = $manifest->layer();

    // Assert.
    $this->assertSame('/app/modules/ct/' . Manifest::FILENAME, $path);
    $this->assertSame('other', $scheme);
    $this->assertSame(['module' => 'ct', 'source' => 'site'], $layer);
    $this->assertNull($manifest->generatedAt);
  }

  /**
   * Tests the default scheme.
   */
  public function testDefaultScheme(): void {
    // Act.
    $scheme = new Manifest('ct', '/app', ['scheme' => 1])->scheme();

    // Assert.
    $this->assertSame('concept_trait', $scheme);
  }

  /**
   * Tests that an untrusted record is not used.
   */
  public function testRecords(): void {
    // Prepare.
    $files = ['src/A.php' => ['hash' => 'abc', 'members' => []]];

    // Act.
    $trusted = new Manifest('ct', '/app', [], $files)->records();
    $untrusted = new Manifest('ct', '/app', [], $files, NULL, FALSE)->records();

    // Assert.
    $this->assertSame($files, $trusted);
    $this->assertSame([], $untrusted);
  }

}
