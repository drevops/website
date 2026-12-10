<?php

declare(strict_types=1);

namespace Drupal\Tests\do_entity\Unit;

use Drupal\Core\Entity\EntityInterface;
use Drupal\do_entity\Entity\Node\Project;
use Drupal\do_entity\Entity\Paragraph\AutomatedList;
use Drupal\do_entity\Entity\Paragraph\Divider;
use Drupal\do_entity\Entity\Paragraph\ManualList;
use Drupal\do_entity\Entity\Paragraph\StepsItem;
use Drupal\link\LinkItemInterface;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the getters and setters of the site field traits.
 *
 * Each getter is checked to read its own field through the matching typed
 * reader, and each setter to write the value it receives to that field.
 */
#[CoversClass(AutomatedList::class)]
#[CoversClass(Divider::class)]
#[CoversClass(ManualList::class)]
#[CoversClass(Project::class)]
#[CoversClass(StepsItem::class)]
#[Group('do_entity')]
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
    yield 'client' => [Project::class, 'getClient', 'getFieldString', 'field_do_n_client', 'Climate Change Authority'];
    yield 'client empty' => [Project::class, 'getClient', 'getFieldString', 'field_do_n_client', NULL];
    yield 'roles' => [Project::class, 'getRoles', 'getFieldStrings', 'field_do_n_role', ['Architect', 'Developer']];
    yield 'delivered at' => [Project::class, 'getDeliveredAt', 'getFieldString', 'field_do_n_delivered_at', 'March 2024'];
    yield 'year' => [Project::class, 'getYear', 'getFieldInteger', 'field_do_n_year', 2024];
    yield 'project status' => [Project::class, 'getProjectStatus', 'getFieldString', 'field_do_n_status', 'completed'];
    yield 'oss contributions' => [Project::class, 'getOssContributions', 'getFieldLinks', 'field_do_n_oss_contributions', []];
    yield 'receive' => [StepsItem::class, 'getReceive', 'getFieldString', 'field_p_receive', 'A written summary.'];
    yield 'size' => [Divider::class, 'getSize', 'getFieldString', 'field_p_size', 'small'];
    yield 'alignment' => [Divider::class, 'getAlignment', 'getFieldString', 'field_p_alignment', 'right'];
    yield 'list layout' => [ManualList::class, 'getListLayout', 'getFieldString', 'field_p_list_layout', 'grid'];
    yield 'topics from page' => [AutomatedList::class, 'getListTopicsFromPage', 'getFieldBoolean', 'field_c_p_list_topics_from_page', TRUE];
    yield 'feed slug' => [AutomatedList::class, 'getFeedSlug', 'getFieldString', 'field_c_p_list_feed_slug', 'blog'];
    yield 'feed title' => [AutomatedList::class, 'getFeedTitle', 'getFieldString', 'field_c_p_list_feed_title', 'Blog'];
    yield 'feed description' => [AutomatedList::class, 'getFeedDescription', 'getFieldString', 'field_c_p_list_feed_description', 'Posts.'];
  }

  /**
   * Tests a reference getter keeps only entities of its own type.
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
    yield 'services' => [Project::class, 'getServices', 'field_do_n_services', NodeInterface::class];
    yield 'technologies' => [Project::class, 'getTechnologies', 'field_do_n_technologies', TermInterface::class];
  }

  /**
   * Tests the sector keeps only a term.
   */
  public function testGetSector(): void {
    $term = $this->createMock(TermInterface::class);

    $entity = $this->mockEntity(Project::class, ['getFieldReferencedEntity']);
    $entity->method('getFieldReferencedEntity')->with('field_do_n_sector')->willReturnOnConsecutiveCalls($term, $this->createMock(EntityInterface::class), NULL);

    $this->assertSame($term, $entity->getSector());
    $this->assertNull($entity->getSector(), 'An entity of another type is dropped.');
    $this->assertNull($entity->getSector(), 'An empty field resolves to NULL.');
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
    yield 'receive' => [StepsItem::class, 'setReceive', ['Outcome'], 'field_p_receive', 'Outcome'];
    yield 'size' => [Divider::class, 'setSize', ['small'], 'field_p_size', 'small'];
    yield 'alignment' => [Divider::class, 'setAlignment', ['left'], 'field_p_alignment', 'left'];
    yield 'list layout' => [ManualList::class, 'setListLayout', ['grid'], 'field_p_list_layout', 'grid'];
    yield 'topics from page' => [AutomatedList::class, 'setListTopicsFromPage', [TRUE], 'field_c_p_list_topics_from_page', TRUE];
    yield 'feed slug' => [AutomatedList::class, 'setFeedSlug', ['blog'], 'field_c_p_list_feed_slug', 'blog'];
    yield 'feed title' => [AutomatedList::class, 'setFeedTitle', ['Blog'], 'field_c_p_list_feed_title', 'Blog'];
    yield 'feed description' => [AutomatedList::class, 'setFeedDescription', [NULL], 'field_c_p_list_feed_description', NULL];
  }

  /**
   * Tests that a site override keeps the CivicTheme getters of its parent.
   */
  public function testOverrideInheritsCivicthemeGetters(): void {
    $entity = $this->mockEntity(AutomatedList::class, ['getFieldString']);
    $entity->expects($this->once())->method('getFieldString')->with('field_c_p_list_content_type')->willReturn('blog');

    $this->assertSame('blog', $entity->getListContentType());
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
