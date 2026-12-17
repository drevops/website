<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\do_base\SvgSanitizer;
use Drupal\file\FileInterface;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that SVG markup is stripped of script before it is stored.
 */
#[CoversClass(SvgSanitizer::class)]
#[Group('do_base')]
class SvgSanitizerTest extends DoBaseUnitTestBase {

  /**
   * Tests the markup that survives sanitizing.
   *
   * @param string $markup
   *   The markup to sanitize.
   * @param string[] $kept
   *   Fragments expected in the result.
   * @param string[] $removed
   *   Fragments expected to be gone from the result.
   */
  #[DataProvider('dataProviderSanitize')]
  public function testSanitize(string $markup, array $kept, array $removed): void {
    // Act.
    $clean = new SvgSanitizer()->sanitize($markup);

    // Assert.
    $this->assertIsString($clean);

    foreach ($kept as $fragment) {
      $this->assertStringContainsString($fragment, $clean);
    }

    foreach ($removed as $fragment) {
      $this->assertStringNotContainsStringIgnoringCase($fragment, $clean);
    }
  }

  /**
   * Data provider for testSanitize().
   */
  public static function dataProviderSanitize(): \Iterator {
    $open = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 16 16">';

    yield 'clean artwork kept' => [$open . '<path d="M0 0h16v16H0z" fill="#000"/></svg>', ['viewBox="0 0 16 16"', '<path d="M0 0h16v16H0z"'], []];
    yield 'script element' => [$open . '<script>alert(1)</script><rect width="1" height="1"/></svg>', ['<rect'], ['<script', 'alert(1)']];
    yield 'event handler' => [$open . '<rect width="1" height="1" onclick="alert(1)"/></svg>', ['<rect'], ['onclick']];
    yield 'onload on the root' => ['<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect width="1" height="1"/></svg>', ['<rect'], ['onload']];
    yield 'javascript link' => [$open . '<a xlink:href="javascript:alert(1)"><rect width="1" height="1"/></a></svg>', ['<rect'], ['javascript:']];
    yield 'foreign object' => [$open . '<foreignObject><iframe src="https://example.com"></iframe></foreignObject></svg>', [], ['foreignObject', '<iframe']];
    yield 'remote reference' => [$open . '<image href="https://example.com/a.png" width="1" height="1"/></svg>', [], ['https://example.com']];
  }

  /**
   * Tests that markup which does not parse as SVG is refused.
   */
  #[DataProvider('dataProviderSanitizeInvalid')]
  public function testSanitizeInvalid(string $markup): void {
    // Act.
    $clean = new SvgSanitizer()->sanitize($markup);

    // Assert.
    $this->assertNull($clean);
  }

  /**
   * Data provider for testSanitizeInvalid().
   */
  public static function dataProviderSanitizeInvalid(): \Iterator {
    yield 'empty' => [''];
    yield 'plain text' => ['not an image'];
    yield 'broken markup' => ['<svg xmlns="http://www.w3.org/2000/svg"><rect'];
  }

  /**
   * Tests sanitizing a file by its path.
   */
  public function testSanitizeFile(): void {
    // Prepare.
    $root = vfsStream::setup('root');
    vfsStream::newFile('image.svg')->withContent('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')->at($root);
    $path = $root->url() . '/image.svg';
    $sanitizer = new SvgSanitizer();

    // Act.
    $clean = $sanitizer->sanitizeFile($path);
    $missing = $sanitizer->sanitizeFile($path . '.missing');

    // Assert.
    $this->assertIsString($clean);
    $this->assertStringNotContainsString('<script', $clean);
    $this->assertNull($missing);
  }

  /**
   * Tests which values count as SVG files.
   */
  #[DataProvider('dataProviderIsSvg')]
  public function testIsSvg(?string $mime_type, bool $expected): void {
    // Prepare.
    $file = NULL;

    if ($mime_type !== NULL) {
      $file = $this->createMock(FileInterface::class);
      $file->method('getMimeType')->willReturn($mime_type);
    }

    // Act.
    $is_svg = SvgSanitizer::isSvg($file);

    // Assert.
    $this->assertSame($expected, $is_svg);
  }

  /**
   * Data provider for testIsSvg().
   */
  public static function dataProviderIsSvg(): \Iterator {
    yield 'an SVG file' => ['image/svg+xml', TRUE];
    yield 'a PNG file' => ['image/png', FALSE];
    yield 'not a file' => [NULL, FALSE];
  }

}
