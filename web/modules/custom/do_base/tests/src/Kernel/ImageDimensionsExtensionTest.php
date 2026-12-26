<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Kernel;

use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\StreamWrapper\PublicStream;
use Drupal\do_base\Twig\ImageDimensionsExtension;
use Drupal\image\Entity\ImageStyle;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the dimensions resolved for a rendered image.
 */
#[Group('do_base')]
#[RunTestsInSeparateProcesses]
class ImageDimensionsExtensionTest extends DoBaseKernelTestBase {

  /**
   * Dimensions of the source image written for each test.
   */
  protected const SOURCE_WIDTH = 800;
  protected const SOURCE_HEIGHT = 400;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'do_base',
  ];

  /**
   * The extension under test.
   */
  protected ImageDimensionsExtension $extension;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installConfig(['system', 'image']);

    $this->extension = $this->container->get('do_base.twig.image_dimensions');

    $directory = 'public://do_test';
    $this->container->get('file_system')->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY);
    $this->writeImage($directory . '/source.png');
  }

  /**
   * Tests the dimensions of images that can be measured.
   */
  public function testMeasurableImage(): void {
    $this->createScaleStyle('do_test_scale', 400);
    $this->createScaleStyle('do_test_convert', 200, 'webp');

    /** @var array<string, array{string, array<string, int>}> $cases */
    $cases = [
      'original' => ['do_test/source.png', ['width' => static::SOURCE_WIDTH, 'height' => static::SOURCE_HEIGHT]],
      'original with a query string' => ['do_test/source.png?itok=abc123', ['width' => static::SOURCE_WIDTH, 'height' => static::SOURCE_HEIGHT]],
      'derivative' => ['styles/do_test_scale/public/do_test/source.png', ['width' => 400, 'height' => 200]],
      // A convert effect appends its extension to the source file name.
      'converted derivative' => ['styles/do_test_convert/public/do_test/source.png.webp', ['width' => 200, 'height' => 100]],
    ];

    foreach ($cases as $label => [$relative, $expected]) {
      $this->assertSame($expected, $this->extension->dimensions($this->publicUrl($relative)), $label);
    }

    // A vector outside the public files reports the ratio in its markup.
    $file = \Drupal::root() . '/do_test_vector.svg';
    file_put_contents($file, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 60"></svg>');
    $dimensions = $this->extension->dimensions('/do_test_vector.svg');
    unlink($file);

    $this->assertSame(['width' => 120, 'height' => 60], $dimensions, 'vector');
  }

  /**
   * Tests that a URL nothing can be measured from yields no dimensions.
   */
  public function testUnmeasurableImage(): void {
    $urls = [
      'null' => NULL,
      'empty' => '',
      'no path' => 'https://example.com',
      'missing vector' => '/themes/custom/absent.svg',
      'absent file' => $this->publicUrl('do_test/absent.png'),
      'absent derivative source' => $this->publicUrl('styles/do_test_scale/public/do_test/absent.png'),
    ];

    foreach ($urls as $label => $url) {
      $this->assertSame([], $this->extension->dimensions($url), $label);
    }
  }

  /**
   * Returns the URL a file in the public directory is served at.
   */
  protected function publicUrl(string $relative): string {
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaScheme('public');
    $this->assertInstanceOf(PublicStream::class, $wrapper);

    return '/' . $wrapper->getDirectoryPath() . '/' . $relative;
  }

  /**
   * Writes a PNG of known dimensions.
   */
  protected function writeImage(string $uri): void {
    $path = $this->container->get('file_system')->realpath($uri);
    $this->assertIsString($path);

    $resource = imagecreatetruecolor(static::SOURCE_WIDTH, static::SOURCE_HEIGHT);
    imagepng($resource, $path);
    imagedestroy($resource);
  }

  /**
   * Creates an image style that scales to a given width.
   *
   * @param string $name
   *   Machine name of the style.
   * @param int $width
   *   Width to scale to.
   * @param string|null $extension
   *   Extension to convert to, or NULL to leave the format alone.
   */
  protected function createScaleStyle(string $name, int $width, ?string $extension = NULL): void {
    $style = ImageStyle::create(['name' => $name, 'label' => $name]);
    $style->addImageEffect([
      'id' => 'image_scale',
      'data' => ['width' => $width, 'height' => NULL, 'upscale' => FALSE],
    ]);

    if ($extension !== NULL) {
      $style->addImageEffect(['id' => 'image_convert', 'data' => ['extension' => $extension]]);
    }

    $style->save();
  }

}
