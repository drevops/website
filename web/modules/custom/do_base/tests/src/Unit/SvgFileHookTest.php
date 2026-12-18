<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Core\File\Exception\FileException;
use Drupal\Core\File\FileSystemInterface;
use Drupal\do_base\Hook\SvgFileHook;
use Drupal\do_base\SvgSanitizer;
use Drupal\file\FileInterface;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LoggerInterface;

/**
 * Tests that an SVG file the hook cannot rewrite is never recorded.
 */
#[CoversClass(SvgFileHook::class)]
#[Group('do_base')]
class SvgFileHookTest extends DoBaseUnitTestBase {

  /**
   * Tests that a read-only SVG file is deleted and its save fails.
   */
  #[DataProvider('dataProviderUnwritableFile')]
  public function testUnwritableFile(bool $delete_fails, int $expected_errors): void {
    // Prepare.
    $root = vfsStream::setup('root');
    vfsStream::newFile('image.svg', 0444)->withContent('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')->at($root);
    $uri = $root->url() . '/image.svg';

    $file = $this->createMock(FileInterface::class);
    $file->method('isNew')->willReturn(TRUE);
    $file->method('getMimeType')->willReturn(SvgSanitizer::MIME_TYPE);
    $file->method('getFileUri')->willReturn($uri);
    $file->expects($this->never())->method('setSize');

    $file_system = $this->createMock(FileSystemInterface::class);
    $delete = $file_system->expects($this->once())->method('delete')->with($uri);

    if ($delete_fails) {
      $delete->willThrowException(new FileException('Permission denied'));
    }

    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->exactly($expected_errors))->method('error');

    // Assert.
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Could not write sanitized markup to ' . $uri);

    // Act.
    new SvgFileHook(new SvgSanitizer(), $file_system, $logger)->presave($file);
  }

  /**
   * Data provider for testUnwritableFile().
   */
  public static function dataProviderUnwritableFile(): \Iterator {
    yield 'file deleted' => [FALSE, 0];
    yield 'deletion fails and is logged' => [TRUE, 1];
  }

}
