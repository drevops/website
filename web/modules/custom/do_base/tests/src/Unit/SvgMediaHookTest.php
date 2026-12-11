<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\ct_entity\Entity\Media\MediaInterface as BundleMediaInterface;
use Drupal\do_base\Hook\SvgMediaHook;
use Drupal\media\MediaInterface;
use Drupal\media\MediaSourceInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that media the hook cannot handle are left untouched.
 */
#[CoversClass(SvgMediaHook::class)]
#[Group('do_base')]
class SvgMediaHookTest extends DoBaseUnitTestBase {

  /**
   * Tests that media without a bundle class and a file source are skipped.
   *
   * @param bool $is_bundle_class
   *   Whether the media item is an instance of the bundle class interface.
   */
  #[DataProvider('dataProviderPresaveIgnoresMedia')]
  public function testPresaveIgnoresMedia(bool $is_bundle_class): void {
    // Prepare.
    $media = $is_bundle_class ? $this->createMock(BundleMediaInterface::class) : $this->createMock(MediaInterface::class);

    if ($is_bundle_class) {
      $media->method('getSource')->willReturn($this->createMock(MediaSourceInterface::class));
    }

    $media->expects($this->never())->method('set');
    $hook = new SvgMediaHook($this->createMock(EntityTypeManagerInterface::class));

    // Act.
    $hook->presave($media);
  }

  /**
   * Data provider for testPresaveIgnoresMedia().
   */
  public static function dataProviderPresaveIgnoresMedia(): \Iterator {
    yield 'media without the bundle class' => [FALSE];
    yield 'bundle class with a source that is not a file' => [TRUE];
  }

}
