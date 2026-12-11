<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\ct_entity\Entity\Media\Image;
use Drupal\ct_entity\Entity\Paragraph\PromoCard;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\media\MediaInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the hand-written image field accessors.
 *
 * The generated field interfaces are covered by CivicthemeFieldAccessorTest.
 */
#[CoversClass(Image::class)]
#[CoversClass(PromoCard::class)]
#[Group('ct_entity')]
class FieldAccessorTest extends UnitTestCase {

  /**
   * Tests the images of a paragraph keep only media items.
   */
  public function testGetImages(): void {
    $first = $this->createMock(MediaInterface::class);
    $last = $this->createMock(MediaInterface::class);

    $entity = $this->mockEntity(PromoCard::class, ['getFieldReferencedEntities']);
    $entity->method('getFieldReferencedEntities')->with('field_c_p_image')->willReturn([0 => $first, 1 => $this->createMock(FileInterface::class), 2 => $last]);

    $this->assertSame([0 => $first, 2 => $last], $entity->getImages());
  }

  /**
   * Tests the first image of a paragraph.
   */
  #[DataProvider('dataProviderGetImage')]
  public function testGetImage(bool $has_images): void {
    $image = $this->createMock(MediaInterface::class);

    $entity = $this->mockEntity(PromoCard::class, ['getFieldReferencedEntities']);
    $entity->method('getFieldReferencedEntities')->with('field_c_p_image')->willReturn($has_images ? [1 => $image, 2 => $this->createMock(MediaInterface::class)] : []);

    $this->assertSame($has_images ? $image : NULL, $entity->getImage());
  }

  /**
   * Data provider for testGetImage.
   */
  public static function dataProviderGetImage(): \Iterator {
    yield 'with images' => [TRUE];
    yield 'without images' => [FALSE];
  }

  /**
   * Tests setting the images of a paragraph.
   */
  public function testSetImages(): void {
    $image = $this->createMock(MediaInterface::class);

    $entity = $this->mockEntity(PromoCard::class, ['set']);
    $entity->expects($this->once())->method('set')->with('field_c_p_image', [$image])->willReturnSelf();

    $this->assertSame($entity, $entity->setImages([3 => $image]));
  }

  /**
   * Tests reading the image item of an image media item.
   */
  #[DataProvider('dataProviderGetImageItem')]
  public function testGetImageItem(bool $has_item, bool $is_empty, bool $expected): void {
    $item = $this->createMock(ImageItem::class);
    $item->method('isEmpty')->willReturn($is_empty);
    $field = $this->createMock(FieldItemListInterface::class);
    $field->method('first')->willReturn($has_item ? $item : NULL);

    $entity = $this->mockEntity(Image::class, ['getFieldItems']);
    $entity->method('getFieldItems')->with('field_c_m_image')->willReturn($field);

    $this->assertSame($expected ? $item : NULL, $entity->getImageItem());
  }

  /**
   * Data provider for testGetImageItem.
   */
  public static function dataProviderGetImageItem(): \Iterator {
    yield 'with an image' => [TRUE, FALSE, TRUE];
    yield 'empty item at delta 0' => [TRUE, TRUE, FALSE];
    yield 'empty field' => [FALSE, FALSE, FALSE];
  }

  /**
   * Tests setting an image file and its alt text on an image media item.
   */
  public function testSetImage(): void {
    $file = $this->createMock(FileInterface::class);
    $file->method('id')->willReturn(42);

    $entity = $this->mockEntity(Image::class, ['set']);
    $entity->expects($this->once())->method('set')->with('field_c_m_image', ['target_id' => 42, 'alt' => 'Logo'])->willReturnSelf();

    $this->assertSame($entity, $entity->setImage($file, 'Logo'));
  }

  /**
   * Creates a bundle class mock that stubs only the given methods.
   *
   * @param class-string<T> $class
   *   The bundle class.
   * @param list<non-empty-string> $methods
   *   The methods to stub.
   *
   * @return T&\PHPUnit\Framework\MockObject\MockObject
   *   The mock.
   *
   * @template T of object
   */
  protected function mockEntity(string $class, array $methods): MockObject {
    return $this->getMockBuilder($class)->disableOriginalConstructor()->onlyMethods($methods)->getMock();
  }

}
