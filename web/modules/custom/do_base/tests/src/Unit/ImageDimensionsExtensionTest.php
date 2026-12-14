<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Image\ImageFactory;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\StreamWrapper\PublicStream;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\do_base\Twig\ImageDimensionsExtension;
use Drupal\image\ImageStyleInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the branches of the dimensions resolver that need no real image.
 */
#[CoversClass(ImageDimensionsExtension::class)]
#[Group('do_base')]
class ImageDimensionsExtensionTest extends DoBaseUnitTestBase {

  /**
   * Directory path of the public files.
   */
  protected const string PUBLIC_PATH = 'sites/default/files';

  /**
   * Tests that a repeated lookup of the same path reads the image once.
   */
  public function testResolvedPathIsMemoised(): void {
    // Prepare.
    $image = $this->createMock(ImageInterface::class);
    $image->method('isValid')->willReturn(TRUE);
    $image->method('getWidth')->willReturn(800);
    $image->method('getHeight')->willReturn(400);
    $image_factory = $this->createMock(ImageFactory::class);
    $image_factory->expects($this->once())->method('get')->with('public://do_test/source.png')->willReturn($image);
    $extension = $this->createExtension($image_factory);
    $url = '/' . self::PUBLIC_PATH . '/do_test/source.png';

    // Act.
    $first = $extension->dimensions($url);
    $second = $extension->dimensions($url);

    // Assert.
    $this->assertSame(['width' => 800, 'height' => 400], $first);
    $this->assertSame($first, $second);
  }

  /**
   * Tests that a style which empties the dimensions yields none.
   */
  public function testStyleEmptyingDimensionsYieldsNothing(): void {
    // Prepare.
    $image = $this->createMock(ImageInterface::class);
    $image->method('isValid')->willReturn(TRUE);
    $image->method('getWidth')->willReturn(800);
    $image->method('getHeight')->willReturn(400);
    $image_factory = $this->createMock(ImageFactory::class);
    $image_factory->method('get')->willReturn($image);
    $style = $this->createMock(ImageStyleInterface::class);
    $style->method('transformDimensions')->willReturnCallback(static function (array &$dimensions): void {
      $dimensions['width'] = NULL;
      $dimensions['height'] = NULL;
    });
    $extension = $this->createExtension($image_factory, $style);

    // Act.
    $dimensions = $extension->dimensions('/' . self::PUBLIC_PATH . '/styles/do_test_empty/public/do_test/source.png');

    // Assert.
    $this->assertSame([], $dimensions);
  }

  /**
   * Tests that a path outside the public files directory needs to be an SVG.
   */
  #[DataProvider('dataProviderNonPublicPathWithoutSvgYieldsNothing')]
  public function testNonPublicPathWithoutSvgYieldsNothing(string $url): void {
    // Prepare.
    $image_factory = $this->createMock(ImageFactory::class);
    $image_factory->expects($this->never())->method('get');

    // Act.
    $dimensions = $this->createExtension($image_factory)->dimensions($url);

    // Assert.
    $this->assertSame([], $dimensions);
  }

  /**
   * Data provider for testNonPublicPathWithoutSvgYieldsNothing().
   */
  public static function dataProviderNonPublicPathWithoutSvgYieldsNothing():\Iterator {
    yield 'a raster image' => ['/themes/custom/drevops/logo.png'];
    yield 'a script' => ['/themes/custom/drevops/script.js'];
    yield 'no extension' => ['/themes/custom/drevops/logo'];
  }

  /**
   * Builds the extension around an image factory and an optional style.
   */
  protected function createExtension(ImageFactory $image_factory, ?ImageStyleInterface $style = NULL): ImageDimensionsExtension {
    $public_stream = $this->createMock(PublicStream::class);
    $public_stream->method('getDirectoryPath')->willReturn(self::PUBLIC_PATH);
    $stream_wrapper_manager = $this->createMock(StreamWrapperManagerInterface::class);
    $stream_wrapper_manager->method('getViaScheme')->with('public')->willReturn($public_stream);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->willReturn($style);
    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')->with('image_style')->willReturn($storage);

    return new ImageDimensionsExtension($image_factory, $stream_wrapper_manager, $entity_type_manager, '/app/web');
  }

}
