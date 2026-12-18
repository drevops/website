<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Kernel;

use Drupal\do_base\EventSubscriber\SvgUploadValidationSubscriber;
use Drupal\do_base\Hook\SvgFileHook;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that SVG files are sanitized on save and rejected when unparseable.
 */
#[CoversClass(SvgFileHook::class)]
#[CoversClass(SvgUploadValidationSubscriber::class)]
#[Group('do_base')]
#[RunTestsInSeparateProcesses]
class SvgFileHookTest extends DoBaseKernelTestBase {

  /**
   * SVG markup carrying script in 2 forms.
   */
  protected const string UNSAFE_SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" onload="alert(1)"><script>alert(2)</script><rect width="16" height="16"/></svg>';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'file', 'ct_entity', 'do_base'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installSchema('file', ['file_usage']);
  }

  /**
   * Tests that a new SVG file is rewritten without its script.
   */
  public function testNewSvgIsSanitized(): void {
    // Act.
    $file = $this->saveFile('svg', self::UNSAFE_SVG);

    // Assert.
    $markup = (string) file_get_contents($file->getFileUri());
    $this->assertStringContainsString('<rect', $markup);
    $this->assertStringContainsString('viewBox="0 0 16 16"', $markup);
    $this->assertStringNotContainsString('<script', $markup);
    $this->assertStringNotContainsString('onload', $markup);
    $this->assertSame(strlen($markup), (int) $file->getSize());
  }

  /**
   * Tests that an unparseable SVG saved without validation is emptied.
   */
  public function testUnparseableSvgIsEmptied(): void {
    // Act.
    $file = $this->saveFile('svg', '<svg><script>alert(1)</script');

    // Assert.
    $this->assertSame('', file_get_contents($file->getFileUri()));
    $this->assertSame(0, (int) $file->getSize());
  }

  /**
   * Tests that files other than SVG and saved SVG files are left alone.
   */
  public function testOtherFilesAreUntouched(): void {
    // Prepare.
    $text = $this->saveFile('txt', '<script>alert(1)</script>');
    $svg = $this->saveFile('svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
    file_put_contents($svg->getFileUri(), self::UNSAFE_SVG);

    // Act.
    $svg->save();

    // Assert.
    $this->assertSame('<script>alert(1)</script>', file_get_contents($text->getFileUri()));
    $this->assertSame(self::UNSAFE_SVG, file_get_contents($svg->getFileUri()));
  }

  /**
   * Tests which uploads the file validator rejects.
   */
  #[DataProvider('dataProviderValidation')]
  public function testValidation(string $extension, string $markup, int $expected_violations): void {
    // Prepare.
    $uri = 'public://upload.' . $extension;
    file_put_contents($uri, $markup);
    $file = File::create(['uri' => $uri, 'filename' => 'upload.' . $extension]);

    // Act.
    $violations = $this->container->get('file.validator')->validate($file, []);

    // Assert.
    $this->assertCount($expected_violations, $violations);

    if ($expected_violations > 0) {
      $this->assertStringContainsString('is not a valid SVG image', (string) $violations->get(0)->getMessage());
    }
  }

  /**
   * Data provider for testValidation().
   */
  public static function dataProviderValidation(): \Iterator {
    yield 'valid SVG with script' => ['svg', self::UNSAFE_SVG, 0];
    yield 'broken SVG' => ['svg', '<svg><rect', 1];
    yield 'text named as SVG' => ['svg', 'not an image', 1];
    yield 'text file' => ['txt', 'not an image', 0];
  }

  /**
   * Saves a new permanent file with the given content.
   */
  protected function saveFile(string $extension, string $content): FileInterface {
    $uri = 'public://' . $this->randomMachineName() . '.' . $extension;
    file_put_contents($uri, $content);

    $file = File::create(['uri' => $uri]);
    $file->setPermanent();
    $file->save();

    return $file;
  }

}
