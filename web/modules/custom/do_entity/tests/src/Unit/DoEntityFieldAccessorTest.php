<?php

declare(strict_types=1);

namespace Drupal\Tests\do_entity\Unit;

use Drupal\Core\Entity\EntityInterface;
use Drupal\do_entity\Entity\BlockContent\Basic as BlockContentBasic;
use Drupal\do_entity\Entity\Media\Package as MediaPackage;
use Drupal\do_entity\Entity\Node\Project as NodeProject;
use Drupal\do_entity\Entity\Paragraph\AutomatedList as ParagraphAutomatedList;
use Drupal\do_entity\Entity\Paragraph\Divider as ParagraphDivider;
use Drupal\do_entity\Entity\Paragraph\FromLibrary as ParagraphFromLibrary;
use Drupal\do_entity\Entity\Paragraph\ManualList as ParagraphManualList;
use Drupal\do_entity\Entity\Paragraph\StepsItem as ParagraphStepsItem;
use Drupal\file\FileInterface;
use Drupal\link\LinkItemInterface;
use Drupal\node\NodeInterface;
use Drupal\paragraphs_library\LibraryItemInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the accessors of the generated do_entity bundle classes.
 *
 * @generated bundle_class_generator
 */
#[CoversClass(BlockContentBasic::class)]
#[CoversClass(MediaPackage::class)]
#[CoversClass(NodeProject::class)]
#[CoversClass(ParagraphAutomatedList::class)]
#[CoversClass(ParagraphDivider::class)]
#[CoversClass(ParagraphFromLibrary::class)]
#[CoversClass(ParagraphManualList::class)]
#[CoversClass(ParagraphStepsItem::class)]
#[Group('do_entity')]
class DoEntityFieldAccessorTest extends UnitTestCase {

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
    yield 'BlockContentBasic::Body' => [BlockContentBasic::class, 'getBody', 'getFieldString', 'body', '<p>[TEST] Text</p>'];
    yield 'NodeProject::Client' => [NodeProject::class, 'getClient', 'getFieldString', 'field_do_n_client', '[TEST] Value'];
    yield 'NodeProject::DeliveredAt' => [NodeProject::class, 'getDeliveredAt', 'getFieldString', 'field_do_n_delivered_at', '[TEST] Value'];
    yield 'NodeProject::OssContributions' => [NodeProject::class, 'getOssContributions', 'getFieldLinks', 'field_do_n_oss_contributions', []];
    yield 'NodeProject::Roles' => [NodeProject::class, 'getRoles', 'getFieldStrings', 'field_do_n_role', ['[TEST] First', '[TEST] Second']];
    yield 'NodeProject::ProjectStatus' => [NodeProject::class, 'getProjectStatus', 'getFieldString', 'field_do_n_status', '[TEST] Value'];
    yield 'NodeProject::Year' => [NodeProject::class, 'getYear', 'getFieldInteger', 'field_do_n_year', 3];
    yield 'ParagraphAutomatedList::FeedDescription' => [ParagraphAutomatedList::class, 'getFeedDescription', 'getFieldString', 'field_c_p_list_feed_description', '[TEST] Value'];
    yield 'ParagraphAutomatedList::FeedSlug' => [ParagraphAutomatedList::class, 'getFeedSlug', 'getFieldString', 'field_c_p_list_feed_slug', '[TEST] Value'];
    yield 'ParagraphAutomatedList::FeedTitle' => [ParagraphAutomatedList::class, 'getFeedTitle', 'getFieldString', 'field_c_p_list_feed_title', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListTopicsFromPage' => [ParagraphAutomatedList::class, 'getListTopicsFromPage', 'getFieldBoolean', 'field_c_p_list_topics_from_page', TRUE];
    yield 'ParagraphManualList::ListLayout' => [ParagraphManualList::class, 'getListLayout', 'getFieldString', 'field_p_list_layout', '[TEST] Value'];
    yield 'ParagraphDivider::Alignment' => [ParagraphDivider::class, 'getAlignment', 'getFieldString', 'field_p_alignment', '[TEST] Value'];
    yield 'ParagraphDivider::Size' => [ParagraphDivider::class, 'getSize', 'getFieldString', 'field_p_size', '[TEST] Value'];
    yield 'ParagraphStepsItem::Receive' => [ParagraphStepsItem::class, 'getReceive', 'getFieldString', 'field_p_receive', '[TEST] Value'];
  }

  /**
   * Tests a single-link getter returns the first link item.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $getter
   *   The getter under test.
   * @param string $field_name
   *   The field the getter reads.
   */
  #[DataProvider('dataProviderLinkGetter')]
  public function testLinkGetter(string $class, string $getter, string $field_name): void {
    $link = $this->createMock(LinkItemInterface::class);

    $entity = $this->mockEntity($class, ['getFieldLinks']);
    $entity->method('getFieldLinks')->with($field_name)->willReturnOnConsecutiveCalls([$link], []);

    $this->assertSame($link, $entity->{$getter}());
    $this->assertNull($entity->{$getter}(), 'An empty field resolves to NULL.');
  }

  /**
   * Data provider for testLinkGetter.
   */
  public static function dataProviderLinkGetter(): \Iterator {
    yield 'NodeProject::LiveUrl' => [NodeProject::class, 'getLiveUrl', 'field_do_n_live_url'];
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
    // A getter typed to EntityInterface accepts every entity, so it has no
    // entity of another type to drop.
    $others = $type === EntityInterface::class ? [] : [$this->createMock(EntityInterface::class)];

    $entity = $this->mockEntity($class, ['getFieldReferencedEntity']);
    $entity->method('getFieldReferencedEntity')->with($field_name)->willReturnOnConsecutiveCalls(...[$expected, ...$others, NULL]);

    $this->assertSame($expected, $entity->{$getter}());

    if ($others !== []) {
      $this->assertNull($entity->{$getter}(), 'An entity of another type is dropped.');
    }

    $this->assertNull($entity->{$getter}(), 'An empty field resolves to NULL.');
  }

  /**
   * Data provider for testEntityGetter.
   */
  public static function dataProviderEntityGetter(): \Iterator {
    yield 'MediaPackage::Package' => [MediaPackage::class, 'getPackage', 'field_do_m_package', FileInterface::class];
    yield 'NodeProject::Sector' => [NodeProject::class, 'getSector', 'field_do_n_sector', TermInterface::class];
    yield 'ParagraphFromLibrary::ReusableParagraph' => [ParagraphFromLibrary::class, 'getReusableParagraph', 'field_reusable_paragraph', LibraryItemInterface::class];
  }

  /**
   * Tests a single-reference setter writes the entity it receives.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $setter
   *   The setter under test.
   * @param string $field_name
   *   The field the setter writes.
   * @param class-string<\Drupal\Core\Entity\EntityInterface> $type
   *   The entity type the setter accepts.
   */
  #[DataProvider('dataProviderEntitySetter')]
  public function testEntitySetter(string $class, string $setter, string $field_name, string $type): void {
    $value = $this->createMock($type);

    $entity = $this->mockEntity($class, ['set']);
    $entity->expects($this->once())->method('set')->with($field_name, $value)->willReturnSelf();

    $this->assertSame($entity, $entity->{$setter}($value));
  }

  /**
   * Data provider for testEntitySetter.
   */
  public static function dataProviderEntitySetter(): \Iterator {
    yield 'MediaPackage::Package' => [MediaPackage::class, 'setPackage', 'field_do_m_package', FileInterface::class];
    yield 'NodeProject::Sector' => [NodeProject::class, 'setSector', 'field_do_n_sector', TermInterface::class];
    yield 'ParagraphFromLibrary::ReusableParagraph' => [ParagraphFromLibrary::class, 'setReusableParagraph', 'field_reusable_paragraph', LibraryItemInterface::class];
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
    $entities = $type === EntityInterface::class ? [0 => $first, 2 => $last] : [0 => $first, 1 => $this->createMock(EntityInterface::class), 2 => $last];

    $entity = $this->mockEntity($class, ['getFieldReferencedEntities']);
    $entity->method('getFieldReferencedEntities')->with($field_name)->willReturn($entities);

    $this->assertSame([0 => $first, 2 => $last], $entity->{$getter}());
  }

  /**
   * Data provider for testEntitiesGetter.
   */
  public static function dataProviderEntitiesGetter(): \Iterator {
    yield 'NodeProject::Services' => [NodeProject::class, 'getServices', 'field_do_n_services', NodeInterface::class];
    yield 'NodeProject::Technologies' => [NodeProject::class, 'getTechnologies', 'field_do_n_technologies', TermInterface::class];
  }

  /**
   * Tests a multi-reference setter writes the entities it receives in order.
   *
   * @param class-string<\Drupal\Core\Entity\ContentEntityBase> $class
   *   The bundle class.
   * @param string $setter
   *   The setter under test.
   * @param string $field_name
   *   The field the setter writes.
   * @param class-string<\Drupal\Core\Entity\EntityInterface> $type
   *   The entity type the setter accepts.
   */
  #[DataProvider('dataProviderEntitiesSetter')]
  public function testEntitiesSetter(string $class, string $setter, string $field_name, string $type): void {
    $first = $this->createMock($type);
    $last = $this->createMock($type);

    $entity = $this->mockEntity($class, ['set']);
    $entity->expects($this->once())->method('set')->with($field_name, [$first, $last])->willReturnSelf();

    $this->assertSame($entity, $entity->{$setter}([3 => $first, 7 => $last]));
  }

  /**
   * Data provider for testEntitiesSetter.
   */
  public static function dataProviderEntitiesSetter(): \Iterator {
    yield 'NodeProject::Services' => [NodeProject::class, 'setServices', 'field_do_n_services', NodeInterface::class];
    yield 'NodeProject::Technologies' => [NodeProject::class, 'setTechnologies', 'field_do_n_technologies', TermInterface::class];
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
    yield 'BlockContentBasic::Body' => [BlockContentBasic::class, 'setBody', ['<p>[TEST] Text</p>', 'plain_text'], 'body', ['value' => '<p>[TEST] Text</p>', 'format' => 'plain_text']];
    yield 'MediaPackage::Package' => [MediaPackage::class, 'setPackage', [NULL], 'field_do_m_package', NULL];
    yield 'NodeProject::Client' => [NodeProject::class, 'setClient', ['[TEST] Value'], 'field_do_n_client', '[TEST] Value'];
    yield 'NodeProject::DeliveredAt' => [NodeProject::class, 'setDeliveredAt', ['[TEST] Value'], 'field_do_n_delivered_at', '[TEST] Value'];
    yield 'NodeProject::LiveUrl' => [NodeProject::class, 'setLiveUrl', ['https://example.com', '[TEST] Link'], 'field_do_n_live_url', ['uri' => 'https://example.com', 'title' => '[TEST] Link']];
    yield 'NodeProject::OssContributions' => [NodeProject::class, 'setOssContributions', [[2 => ['uri' => 'internal:/']]], 'field_do_n_oss_contributions', [['uri' => 'internal:/']]];
    yield 'NodeProject::Roles' => [NodeProject::class, 'setRoles', [['first' => '[TEST] First', 'second' => '[TEST] Second']], 'field_do_n_role', ['[TEST] First', '[TEST] Second']];
    yield 'NodeProject::Sector' => [NodeProject::class, 'setSector', [NULL], 'field_do_n_sector', NULL];
    yield 'NodeProject::Services' => [NodeProject::class, 'setServices', [[]], 'field_do_n_services', []];
    yield 'NodeProject::ProjectStatus' => [NodeProject::class, 'setProjectStatus', ['[TEST] Value'], 'field_do_n_status', '[TEST] Value'];
    yield 'NodeProject::Technologies' => [NodeProject::class, 'setTechnologies', [[]], 'field_do_n_technologies', []];
    yield 'NodeProject::Year' => [NodeProject::class, 'setYear', [3], 'field_do_n_year', 3];
    yield 'ParagraphAutomatedList::FeedDescription' => [ParagraphAutomatedList::class, 'setFeedDescription', ['[TEST] Value'], 'field_c_p_list_feed_description', '[TEST] Value'];
    yield 'ParagraphAutomatedList::FeedSlug' => [ParagraphAutomatedList::class, 'setFeedSlug', ['[TEST] Value'], 'field_c_p_list_feed_slug', '[TEST] Value'];
    yield 'ParagraphAutomatedList::FeedTitle' => [ParagraphAutomatedList::class, 'setFeedTitle', ['[TEST] Value'], 'field_c_p_list_feed_title', '[TEST] Value'];
    yield 'ParagraphAutomatedList::ListTopicsFromPage' => [ParagraphAutomatedList::class, 'setListTopicsFromPage', [TRUE], 'field_c_p_list_topics_from_page', TRUE];
    yield 'ParagraphManualList::ListLayout' => [ParagraphManualList::class, 'setListLayout', ['[TEST] Value'], 'field_p_list_layout', '[TEST] Value'];
    yield 'ParagraphDivider::Alignment' => [ParagraphDivider::class, 'setAlignment', ['[TEST] Value'], 'field_p_alignment', '[TEST] Value'];
    yield 'ParagraphDivider::Size' => [ParagraphDivider::class, 'setSize', ['[TEST] Value'], 'field_p_size', '[TEST] Value'];
    yield 'ParagraphFromLibrary::ReusableParagraph' => [ParagraphFromLibrary::class, 'setReusableParagraph', [NULL], 'field_reusable_paragraph', NULL];
    yield 'ParagraphStepsItem::Receive' => [ParagraphStepsItem::class, 'setReceive', ['[TEST] Value'], 'field_p_receive', '[TEST] Value'];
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
