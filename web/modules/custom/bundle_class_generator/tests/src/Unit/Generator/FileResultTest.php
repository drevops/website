<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Generator;

use Drupal\bundle_class_generator\Generator\FileResult;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the outcome of rendering 1 file.
 */
#[CoversClass(FileResult::class)]
#[Group('bundle_class_generator')]
class FileResultTest extends UnitTestCase {

  /**
   * Tests which statuses change the file on disk.
   */
  #[DataProvider('dataProviderIsChange')]
  public function testIsChange(string $status, bool $expected): void {
    // Act.
    $result = new FileResult('ct', 'src/Entity/Node/Page.php', '/app/ct/src/Entity/Node/Page.php', $status, '[TEST] old', '[TEST] new');

    // Assert.
    $this->assertSame($expected, $result->isChange());
    $this->assertSame('ct', $result->module);
    $this->assertSame('src/Entity/Node/Page.php', $result->path);
    $this->assertSame('/app/ct/src/Entity/Node/Page.php', $result->absolutePath);
    $this->assertSame($status, $result->status);
    $this->assertSame('[TEST] old', $result->old);
    $this->assertSame('[TEST] new', $result->new);
  }

  /**
   * Data provider for testIsChange.
   */
  public static function dataProviderIsChange(): \Iterator {
    yield 'created' => [FileResult::CREATED, TRUE];
    yield 'updated' => [FileResult::UPDATED, TRUE];
    yield 'deleted' => [FileResult::DELETED, TRUE];
    yield 'unchanged' => [FileResult::UNCHANGED, FALSE];
    yield 'preserved' => [FileResult::PRESERVED, FALSE];
  }

}
