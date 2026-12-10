<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit\Entity;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\do_base\Entity\BlockContent\Banner;
use Drupal\do_base\Entity\Media\Image;
use Drupal\do_base\Entity\Node\Blog;
use Drupal\do_base\Entity\Node\Project;
use Drupal\do_base\Entity\Paragraph\AutomatedList;
use Drupal\do_base\Entity\Paragraph\Divider;
use Drupal\do_base\Entity\Paragraph\ImageList;
use Drupal\do_base\Entity\Paragraph\ManualList;
use Drupal\do_base\Entity\Paragraph\PromoCardRef;
use Drupal\do_base\Entity\Paragraph\Steps;
use Drupal\do_base\Entity\Paragraph\StepsItem;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\link\LinkItemInterface;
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
 * Tests the getters and setters the field traits add to bundle classes.
 *
 * Each getter is checked to read its own field through the matching typed
 * reader, and each setter to write the value it receives to that field.
 */
#[CoversClass(Banner::class)]
#[CoversClass(Image::class)]
#[CoversClass(Blog::class)]
#[CoversClass(Project::class)]
#[CoversClass(AutomatedList::class)]
#[CoversClass(Divider::class)]
#[CoversClass(ImageList::class)]
#[CoversClass(ManualList::class)]
#[CoversClass(PromoCardRef::class)]
#[CoversClass(Steps::class)]
#[CoversClass(StepsItem::class)]
#[Group('do_base')]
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
    yield 'show toc' => [Project::class, 'getShowToc', 'getFieldBoolean', 'field_c_n_show_toc', TRUE];
    yield 'hide tags' => [Blog::class, 'getHideTags', 'getFieldBoolean', 'field_c_n_hide_tags', FALSE];
    yield 'node banner type' => [Project::class, 'getBannerType', 'getFieldString', 'field_c_n_banner_type', 'intro'];
    yield 'client' => [Project::class, 'getClient', 'getFieldString', 'field_do_n_client', 'Climate Change Authority'];
    yield 'client empty' => [Project::class, 'getClient', 'getFieldString', 'field_do_n_client', NULL];
    yield 'roles' => [Project::class, 'getRoles', 'getFieldStrings', 'field_do_n_role', ['Architect', 'Developer']];
    yield 'delivered at' => [Project::class, 'getDeliveredAt', 'getFieldString', 'field_do_n_delivered_at', 'March 2024'];
    yield 'year' => [Project::class, 'getYear', 'getFieldInteger', 'field_do_n_year', 2024];
    yield 'project status' => [Project::class, 'getProjectStatus', 'getFieldString', 'field_do_n_status', 'completed'];
    yield 'oss contributions' => [Project::class, 'getOssContributions', 'getFieldLinks', 'field_do_n_oss_contributions', []];
    yield 'paragraph title' => [StepsItem::class, 'getTitle', 'getFieldString', 'field_c_p_title', 'The first conversation'];
    yield 'paragraph summary' => [StepsItem::class, 'getSummaryText', 'getFieldString', 'field_c_p_summary', 'We listen.'];
    yield 'receive' => [StepsItem::class, 'getReceive', 'getFieldString', 'field_p_receive', 'A written summary.'];
    yield 'content' => [Steps::class, 'getContent', 'getFieldString', 'field_c_p_content', '<p>Text</p>'];
    yield 'size' => [Divider::class, 'getSize', 'getFieldString', 'field_p_size', 'small'];
    yield 'alignment' => [Divider::class, 'getAlignment', 'getFieldString', 'field_p_alignment', 'right'];
    yield 'list layout' => [ManualList::class, 'getListLayout', 'getFieldString', 'field_p_list_layout', 'grid'];
    yield 'topics from page' => [AutomatedList::class, 'getListTopicsFromPage', 'getFieldBoolean', 'field_c_p_list_topics_from_page', TRUE];
    yield 'list content type' => [AutomatedList::class, 'getListContentType', 'getFieldString', 'field_c_p_list_content_type', 'blog'];
    yield 'list topic IDs' => [AutomatedList::class, 'getListTopicIds', 'getFieldTargetIds', 'field_c_p_list_topics', [1, 2]];
    yield 'list site section IDs' => [AutomatedList::class, 'getListSiteSectionIds', 'getFieldTargetIds', 'field_c_p_list_site_sections', [5]];
    yield 'feed slug' => [AutomatedList::class, 'getFeedSlug', 'getFieldString', 'field_c_p_list_feed_slug', 'blog'];
    yield 'feed title' => [AutomatedList::class, 'getFeedTitle', 'getFieldString', 'field_c_p_list_feed_title', 'Blog'];
    yield 'feed description' => [AutomatedList::class, 'getFeedDescription', 'getFieldString', 'field_c_p_list_feed_description', 'Posts.'];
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
    yield 'thumbnail' => [Project::class, 'getThumbnail', 'field_c_n_thumbnail', MediaInterface::class];
    yield 'banner background' => [Project::class, 'getBannerBackground', 'field_c_n_banner_background', MediaInterface::class];
    yield 'banner featured image' => [Blog::class, 'getBannerFeaturedImage', 'field_c_n_banner_featured_image', MediaInterface::class];
    yield 'sector' => [Project::class, 'getSector', 'field_do_n_sector', TermInterface::class];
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
    yield 'topics' => [Blog::class, 'getTopics', 'field_c_n_topics', TermInterface::class];
    yield 'services' => [Project::class, 'getServices', 'field_do_n_services', NodeInterface::class];
    yield 'technologies' => [Project::class, 'getTechnologies', 'field_do_n_technologies', TermInterface::class];
    yield 'list items' => [Steps::class, 'getListItems', 'field_c_p_list_items', ParagraphInterface::class];
    yield 'list topics' => [AutomatedList::class, 'getListTopics', 'field_c_p_list_topics', TermInterface::class];
    yield 'list site sections' => [AutomatedList::class, 'getListSiteSections', 'field_c_p_list_site_sections', TermInterface::class];
    yield 'images' => [ImageList::class, 'getImages', 'field_c_p_image', MediaInterface::class];
  }

  /**
   * Tests the first image of a multi-value image field.
   */
  #[DataProvider('dataProviderGetImage')]
  public function testGetImage(bool $has_images): void {
    $image = $this->createMock(MediaInterface::class);

    $entity = $this->mockEntity(ImageList::class, ['getFieldReferencedEntities']);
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
   * Tests the live site link is the first link item.
   */
  #[DataProvider('dataProviderGetLiveUrl')]
  public function testGetLiveUrl(bool $has_link): void {
    $link = $this->createMock(LinkItemInterface::class);

    $entity = $this->mockEntity(Project::class, ['getFieldLinks']);
    $entity->method('getFieldLinks')->with('field_do_n_live_url')->willReturn($has_link ? [$link] : []);

    $this->assertSame($has_link ? $link : NULL, $entity->getLiveUrl());
  }

  /**
   * Data provider for testGetLiveUrl.
   */
  public static function dataProviderGetLiveUrl(): \Iterator {
    yield 'with a link' => [TRUE];
    yield 'without a link' => [FALSE];
  }

  /**
   * Tests the label of the project status.
   */
  #[DataProvider('dataProviderGetProjectStatusLabel')]
  public function testGetProjectStatusLabel(?string $key, ?string $expected): void {
    $entity = $this->mockEntity(Project::class, ['getFieldString', 'getProjectStatusAllowedValues']);
    $entity->method('getFieldString')->with('field_do_n_status')->willReturn($key);
    $entity->method('getProjectStatusAllowedValues')->willReturn(['completed' => 'Completed', 'ongoing' => 'Ongoing']);

    $this->assertSame($expected, $entity->getProjectStatusLabel());
  }

  /**
   * Data provider for testGetProjectStatusLabel.
   */
  public static function dataProviderGetProjectStatusLabel(): \Iterator {
    yield 'empty field' => [NULL, NULL];
    yield 'allowed key' => ['completed', 'Completed'];
    yield 'retired key' => ['archived', 'archived'];
  }

  /**
   * Tests reading the image item of an image media item.
   */
  #[DataProvider('dataProviderGetImageItem')]
  public function testGetImageItem(bool $has_item): void {
    $item = $this->createMock(ImageItem::class);
    $field = $this->createMock(FieldItemListInterface::class);
    $field->method('first')->willReturn($has_item ? $item : NULL);

    $entity = $this->mockEntity(Image::class, ['getFieldItems']);
    $entity->method('getFieldItems')->with('field_c_m_image')->willReturn($field);

    $this->assertSame($has_item ? $item : NULL, $entity->getImageItem());
  }

  /**
   * Data provider for testGetImageItem.
   */
  public static function dataProviderGetImageItem(): \Iterator {
    yield 'with an image' => [TRUE];
    yield 'empty field' => [FALSE];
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
    yield 'show toc' => [Project::class, 'setShowToc', [TRUE], 'field_c_n_show_toc', TRUE];
    yield 'hide tags' => [Blog::class, 'setHideTags', [FALSE], 'field_c_n_hide_tags', FALSE];
    yield 'topics' => [Blog::class, 'setTopics', [[3 => 'a', 5 => 'b']], 'field_c_n_topics', ['a', 'b']];
    yield 'thumbnail cleared' => [Project::class, 'setThumbnail', [NULL], 'field_c_n_thumbnail', NULL];
    yield 'node banner type' => [Project::class, 'setBannerType', ['intro'], 'field_c_n_banner_type', 'intro'];
    yield 'banner background cleared' => [Project::class, 'setBannerBackground', [NULL], 'field_c_n_banner_background', NULL];
    yield 'banner featured image cleared' => [Project::class, 'setBannerFeaturedImage', [NULL], 'field_c_n_banner_featured_image', NULL];
    yield 'client' => [Project::class, 'setClient', ['Climate Change Authority'], 'field_do_n_client', 'Climate Change Authority'];
    yield 'roles' => [Project::class, 'setRoles', [['Architect']], 'field_do_n_role', ['Architect']];
    yield 'roles with string keys' => [Project::class, 'setRoles', [['first' => 'Architect', 'second' => 'Developer']], 'field_do_n_role', ['Architect', 'Developer']];
    yield 'delivered at' => [Project::class, 'setDeliveredAt', [NULL], 'field_do_n_delivered_at', NULL];
    yield 'year' => [Project::class, 'setYear', [2024], 'field_do_n_year', 2024];
    yield 'project status' => [Project::class, 'setProjectStatus', ['completed'], 'field_do_n_status', 'completed'];
    yield 'live url' => [Project::class, 'setLiveUrl', ['https://example.com', 'Site'], 'field_do_n_live_url', ['uri' => 'https://example.com', 'title' => 'Site']];
    yield 'live url without title' => [Project::class, 'setLiveUrl', ['internal:/'], 'field_do_n_live_url', ['uri' => 'internal:/', 'title' => '']];
    yield 'sector cleared' => [Project::class, 'setSector', [NULL], 'field_do_n_sector', NULL];
    yield 'services' => [Project::class, 'setServices', [[]], 'field_do_n_services', []];
    yield 'technologies' => [Project::class, 'setTechnologies', [[]], 'field_do_n_technologies', []];
    yield 'oss contributions' => [Project::class, 'setOssContributions', [[2 => ['uri' => 'internal:/']]], 'field_do_n_oss_contributions', [['uri' => 'internal:/']]];
    yield 'paragraph title' => [StepsItem::class, 'setTitle', ['Step'], 'field_c_p_title', 'Step'];
    yield 'content with format' => [Steps::class, 'setContent', ['<p>Text</p>', 'civictheme_rich_text'], 'field_c_p_content', ['value' => '<p>Text</p>', 'format' => 'civictheme_rich_text']];
    yield 'content without format' => [Steps::class, 'setContent', ['<p>Text</p>'], 'field_c_p_content', ['value' => '<p>Text</p>', 'format' => NULL]];
    yield 'content cleared' => [Steps::class, 'setContent', [NULL], 'field_c_p_content', NULL];
    yield 'paragraph summary' => [StepsItem::class, 'setSummaryText', ['Summary'], 'field_c_p_summary', 'Summary'];
    yield 'reference cleared' => [PromoCardRef::class, 'setReference', [NULL], 'field_c_p_reference', NULL];
    yield 'images' => [ImageList::class, 'setImages', [[]], 'field_c_p_image', []];
    yield 'list items' => [Steps::class, 'setListItems', [[]], 'field_c_p_list_items', []];
    yield 'receive' => [StepsItem::class, 'setReceive', ['Outcome'], 'field_p_receive', 'Outcome'];
    yield 'size' => [Divider::class, 'setSize', ['small'], 'field_p_size', 'small'];
    yield 'alignment' => [Divider::class, 'setAlignment', ['left'], 'field_p_alignment', 'left'];
    yield 'list layout' => [ManualList::class, 'setListLayout', ['grid'], 'field_p_list_layout', 'grid'];
    yield 'topics from page' => [AutomatedList::class, 'setListTopicsFromPage', [TRUE], 'field_c_p_list_topics_from_page', TRUE];
    yield 'list content type' => [AutomatedList::class, 'setListContentType', ['blog'], 'field_c_p_list_content_type', 'blog'];
    yield 'list topics' => [AutomatedList::class, 'setListTopics', [[]], 'field_c_p_list_topics', []];
    yield 'list site sections' => [AutomatedList::class, 'setListSiteSections', [[]], 'field_c_p_list_site_sections', []];
    yield 'feed slug' => [AutomatedList::class, 'setFeedSlug', ['blog'], 'field_c_p_list_feed_slug', 'blog'];
    yield 'feed title' => [AutomatedList::class, 'setFeedTitle', ['Blog'], 'field_c_p_list_feed_title', 'Blog'];
    yield 'feed description' => [AutomatedList::class, 'setFeedDescription', [NULL], 'field_c_p_list_feed_description', NULL];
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
