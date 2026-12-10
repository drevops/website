<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\ct_entity\Entity\BlockContent\Banner;
use Drupal\ct_entity\Entity\Media\Image;
use Drupal\ct_entity\Entity\Node\Page;
use Drupal\ct_entity\Entity\Paragraph\AutomatedList;
use Drupal\ct_entity\Entity\Paragraph\ManualList;
use Drupal\ct_entity\Entity\Paragraph\PromoCard;
use Drupal\ct_entity\Entity\Paragraph\PromoCardRef;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the getters and setters of the CivicTheme field traits.
 *
 * Each getter is checked to read its own field through the matching typed
 * reader, and each setter to write the value it receives to that field.
 */
#[CoversClass(AutomatedList::class)]
#[CoversClass(Banner::class)]
#[CoversClass(Image::class)]
#[CoversClass(ManualList::class)]
#[CoversClass(Page::class)]
#[CoversClass(PromoCard::class)]
#[CoversClass(PromoCardRef::class)]
#[Group('ct_entity')]
class FieldAccessorTest extends UnitTestCase {

  /**
   * Tests a getter that returns the value its typed reader resolves.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param non-empty-string $reader
   *   The typed reader the getter delegates to.
   * @param string $field_name
   *   The field the getter reads.
   * @param mixed $value
   *   The value the reader returns.
   */
  #[DataProvider('dataProviderValueGetter')]
  public function testValueGetter(string $class, string $getter, string $reader, string $field_name, mixed $value): void {
    $entity = $this->mockEntity($class, [$reader]);
    $entity->expects($this->once())->method($reader)->with($field_name)->willReturn($value);

    $this->assertSame($value, $entity->{$getter}());
  }

  /**
   * Data provider for testValueGetter.
   */
  public static function dataProviderValueGetter(): \Iterator {
    yield 'show toc' => [Page::class, 'getShowToc', 'getFieldBoolean', 'field_c_n_show_toc', TRUE];
    yield 'hide tags' => [Page::class, 'getHideTags', 'getFieldBoolean', 'field_c_n_hide_tags', FALSE];
    yield 'node banner type' => [Page::class, 'getBannerType', 'getFieldString', 'field_c_n_banner_type', 'intro'];
    yield 'node banner type empty' => [Page::class, 'getBannerType', 'getFieldString', 'field_c_n_banner_type', NULL];
    yield 'paragraph title' => [PromoCard::class, 'getTitle', 'getFieldString', 'field_c_p_title', 'Senior delivery'];
    yield 'paragraph summary' => [PromoCard::class, 'getSummaryText', 'getFieldString', 'field_c_p_summary', 'We listen.'];
    yield 'content' => [ManualList::class, 'getContent', 'getFieldString', 'field_c_p_content', '<p>Text</p>'];
    yield 'list content type' => [AutomatedList::class, 'getListContentType', 'getFieldString', 'field_c_p_list_content_type', 'blog'];
    yield 'list topic IDs' => [AutomatedList::class, 'getListTopicIds', 'getFieldTargetIds', 'field_c_p_list_topics', [1, 2]];
    yield 'list site section IDs' => [AutomatedList::class, 'getListSiteSectionIds', 'getFieldTargetIds', 'field_c_p_list_site_sections', [5]];
    yield 'block banner type' => [Banner::class, 'getBannerType', 'getFieldString', 'field_c_b_banner_type', 'default'];
  }

  /**
   * Tests a single-reference getter keeps only an entity of its own type.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   * @param class-string<\Drupal\Core\Entity\EntityInterface> $type
   *   The entity type the getter returns.
   */
  #[DataProvider('dataProviderEntityGetter')]
  public function testEntityGetter(string $class, string $getter, string $field_name, string $type): void {
    $expected = $this->createMock($type);

    $entity = $this->mockEntity($class, ['getFieldReferencedEntity']);
    $entity->method('getFieldReferencedEntity')->with($field_name)->willReturnOnConsecutiveCalls($expected, $this->createMock(EntityInterface::class), NULL);

    $this->assertSame($expected, $entity->{$getter}());
    $this->assertNull($entity->{$getter}(), 'An entity of another type is dropped.');
    $this->assertNull($entity->{$getter}(), 'An empty field resolves to NULL.');
  }

  /**
   * Data provider for testEntityGetter.
   */
  public static function dataProviderEntityGetter(): \Iterator {
    yield 'thumbnail' => [Page::class, 'getThumbnail', 'field_c_n_thumbnail', MediaInterface::class];
    yield 'banner background' => [Page::class, 'getBannerBackground', 'field_c_n_banner_background', MediaInterface::class];
    yield 'banner featured image' => [Page::class, 'getBannerFeaturedImage', 'field_c_n_banner_featured_image', MediaInterface::class];
    yield 'reference' => [PromoCardRef::class, 'getReference', 'field_c_p_reference', NodeInterface::class];
    yield 'block background image' => [Banner::class, 'getBackgroundImage', 'field_c_b_background_image', MediaInterface::class];
    yield 'block featured image' => [Banner::class, 'getFeaturedImage', 'field_c_b_featured_image', MediaInterface::class];
  }

  /**
   * Tests a multi-reference getter keeps only entities of its own type.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   * @param class-string<\Drupal\Core\Entity\EntityInterface> $type
   *   The entity type the getter returns.
   */
  #[DataProvider('dataProviderEntitiesGetter')]
  public function testEntitiesGetter(string $class, string $getter, string $field_name, string $type): void {
    $first = $this->createMock($type);
    $last = $this->createMock($type);

    $entity = $this->mockEntity($class, ['getFieldReferencedEntities']);
    $entity->method('getFieldReferencedEntities')->with($field_name)->willReturn([0 => $first, 1 => $this->createMock(EntityInterface::class), 2 => $last]);

    $this->assertSame([0 => $first, 2 => $last], $entity->{$getter}());
  }

  /**
   * Data provider for testEntitiesGetter.
   */
  public static function dataProviderEntitiesGetter(): \Iterator {
    yield 'topics' => [Page::class, 'getTopics', 'field_c_n_topics', TermInterface::class];
    yield 'list items' => [ManualList::class, 'getListItems', 'field_c_p_list_items', ParagraphInterface::class];
    yield 'list topics' => [AutomatedList::class, 'getListTopics', 'field_c_p_list_topics', TermInterface::class];
    yield 'list site sections' => [AutomatedList::class, 'getListSiteSections', 'field_c_p_list_site_sections', TermInterface::class];
    yield 'images' => [PromoCard::class, 'getImages', 'field_c_p_image', MediaInterface::class];
  }

  /**
   * Tests the first image of a multi-value image field.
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
   * Tests a setter writes the value it receives to its field.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $setter
   *   The setter under test.
   * @param array $arguments
   *   The arguments passed to the setter.
   * @param string $field_name
   *   The field the setter writes.
   * @param mixed $expected
   *   The value written to the field.
   */
  #[DataProvider('dataProviderSetter')]
  public function testSetter(string $class, string $setter, array $arguments, string $field_name, mixed $expected): void {
    $entity = $this->mockEntity($class, ['set']);
    $entity->expects($this->once())->method('set')->with($field_name, $expected)->willReturnSelf();

    $this->assertSame($entity, $entity->{$setter}(...$arguments));
  }

  /**
   * Data provider for testSetter.
   */
  public static function dataProviderSetter(): \Iterator {
    yield 'show toc' => [Page::class, 'setShowToc', [TRUE], 'field_c_n_show_toc', TRUE];
    yield 'hide tags' => [Page::class, 'setHideTags', [FALSE], 'field_c_n_hide_tags', FALSE];
    yield 'topics' => [Page::class, 'setTopics', [[3 => 'a', 5 => 'b']], 'field_c_n_topics', ['a', 'b']];
    yield 'thumbnail cleared' => [Page::class, 'setThumbnail', [NULL], 'field_c_n_thumbnail', NULL];
    yield 'node banner type' => [Page::class, 'setBannerType', ['intro'], 'field_c_n_banner_type', 'intro'];
    yield 'banner background cleared' => [Page::class, 'setBannerBackground', [NULL], 'field_c_n_banner_background', NULL];
    yield 'banner featured image cleared' => [Page::class, 'setBannerFeaturedImage', [NULL], 'field_c_n_banner_featured_image', NULL];
    yield 'paragraph title' => [PromoCard::class, 'setTitle', ['Senior delivery'], 'field_c_p_title', 'Senior delivery'];
    yield 'paragraph summary' => [PromoCard::class, 'setSummaryText', ['Summary'], 'field_c_p_summary', 'Summary'];
    yield 'images' => [PromoCard::class, 'setImages', [[]], 'field_c_p_image', []];
    yield 'content with format' => [ManualList::class, 'setContent', ['<p>Text</p>', 'civictheme_rich_text'], 'field_c_p_content', ['value' => '<p>Text</p>', 'format' => 'civictheme_rich_text']];
    yield 'content without format' => [ManualList::class, 'setContent', ['<p>Text</p>'], 'field_c_p_content', ['value' => '<p>Text</p>', 'format' => NULL]];
    yield 'content cleared' => [ManualList::class, 'setContent', [NULL], 'field_c_p_content', NULL];
    yield 'list items' => [ManualList::class, 'setListItems', [[]], 'field_c_p_list_items', []];
    yield 'reference cleared' => [PromoCardRef::class, 'setReference', [NULL], 'field_c_p_reference', NULL];
    yield 'list content type' => [AutomatedList::class, 'setListContentType', ['blog'], 'field_c_p_list_content_type', 'blog'];
    yield 'list topics' => [AutomatedList::class, 'setListTopics', [[]], 'field_c_p_list_topics', []];
    yield 'list site sections' => [AutomatedList::class, 'setListSiteSections', [[]], 'field_c_p_list_site_sections', []];
    yield 'block banner type' => [Banner::class, 'setBannerType', ['default'], 'field_c_b_banner_type', 'default'];
    yield 'block background image cleared' => [Banner::class, 'setBackgroundImage', [NULL], 'field_c_b_background_image', NULL];
    yield 'block featured image cleared' => [Banner::class, 'setFeaturedImage', [NULL], 'field_c_b_featured_image', NULL];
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
