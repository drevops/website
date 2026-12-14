<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Analysis;

use Drupal\do_entity\Entity\Node\Project;
use BcgCore\CoreEntity;
use BcgCore\CoreTrait;
use Drupal\bcg_fixture_legacy\Entity\Node\LegacyEvent;
use Drupal\bcg_fixture_legacy\Entity\Node\LegacyFormatTrait;
use Drupal\bcg_fixture_legacy\Entity\Node\LegacyStory;
use Drupal\bcg_fixture_site\Entity\Node\Story as SiteStory;
use Drupal\bcg_fixture_site\Entity\Node\StoryLabelTrait;
use Drupal\bcg_fixture_upstream\Entity\Node\AbstractNode;
use Drupal\bcg_fixture_upstream\Entity\Node\LandingPage;
use Drupal\bcg_fixture_upstream\Entity\Node\NodeInterface;
use Drupal\bcg_fixture_upstream\Entity\Node\Story;
use Drupal\bcg_fixture_upstream\Entity\Node\SubtitleFieldTrait;
use Drupal\bcg_fixture_upstream\Entity\Node\TagsFieldInterface;
use Drupal\bcg_fixture_upstream\Entity\Node\TagsFieldTrait;
use Drupal\bcg_fixture_upstream\Entity\SubtitleFieldInterface;
use Drupal\bundle_class_generator\Analysis\AccessorInfo;
use Drupal\bundle_class_generator\Analysis\ClassInspector;
use Drupal\ct_entity\Entity\Node\Page;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface as CoreNodeInterface;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\InspectorTrait;
use Drupal\Tests\UnitTestCase;
use PhpParser\NodeFinder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests reading bundle classes, their hierarchy and their field reads.
 */
#[CoversClass(ClassInspector::class)]
#[CoversClass(AccessorInfo::class)]
#[Group('bundle_class_generator')]
class ClassInspectorTest extends UnitTestCase {

  use InspectorTrait;

  /**
   * The bundle definitions the inspector resolves classes from.
   */
  protected const array BUNDLE_INFO = [
    'node' => [
      'fx_story' => ['label' => '[TEST] Story', 'class' => SiteStory::class],
      'fx_home' => ['label' => '[TEST] Home', 'class' => LandingPage::class],
      'fx_event' => ['label' => '[TEST] Event', 'class' => LegacyEvent::class],
      'fx_plain' => ['label' => '[TEST] Plain'],
      'fx_missing' => ['label' => '[TEST] Missing', 'class' => 'Drupal\bcg_fixture_upstream\Entity\Node\Missing'],
    ],
    'media' => [
      'fx_image' => ['label' => '[TEST] Image'],
    ],
    'block_content' => [
      'fx_banner' => ['label' => '[TEST] Banner', 'class' => LegacyStory::class],
    ],
  ];

  /**
   * Tests resolving the class each bundle loads as.
   *
   * @param list<string> $entity_type_ids
   *   The entity types.
   * @param list<string> $bundles
   *   The bundles.
   * @param array<string, array<string, string>> $expected
   *   The expected classes.
   */
  #[DataProvider('dataProviderBundleClasses')]
  public function testBundleClasses(array $entity_type_ids, array $bundles, array $expected): void {
    $inspector = $this->createInspector(self::BUNDLE_INFO);

    $this->assertSame($expected, $inspector->bundleClasses($entity_type_ids, $bundles));
  }

  /**
   * Data provider for testBundleClasses.
   */
  public static function dataProviderBundleClasses(): \Iterator {
    yield 'every entity type' => [
      [],
      [],
      [
        'block_content' => ['fx_banner' => LegacyStory::class],
        'node' => ['fx_event' => LegacyEvent::class, 'fx_home' => LandingPage::class, 'fx_story' => SiteStory::class],
      ],
    ];
    yield 'listed entity types, sorted' => [
      ['node', 'block_content'],
      [],
      [
        'block_content' => ['fx_banner' => LegacyStory::class],
        'node' => ['fx_event' => LegacyEvent::class, 'fx_home' => LandingPage::class, 'fx_story' => SiteStory::class],
      ],
    ];
    yield 'bundle filter' => [['node'], ['fx_story', 'fx_plain', 'fx_missing'], ['node' => ['fx_story' => SiteStory::class]]];
    yield 'entity type without bundle classes' => [['media'], [], []];
    yield 'unknown entity type' => [['[TEST] unknown'], [], []];
  }

  /**
   * Tests getting the module of a class by its namespace.
   */
  #[DataProvider('dataProviderModuleOf')]
  public function testModuleOf(string $name, string $expected): void {
    $this->assertSame($expected, ClassInspector::moduleOf($name));
  }

  /**
   * Data provider for testModuleOf.
   */
  public static function dataProviderModuleOf(): \Iterator {
    yield 'module class' => [Page::class, 'ct_entity'];
    yield 'leading backslash' => [Project::class, 'do_entity'];
    yield 'module root namespace' => [CoreNodeInterface::class, 'node'];
    yield 'too short for a module' => ['Drupal\Foo', 'drupal'];
    yield 'vendor namespace' => [CoreEntity::class, 'bcgcore'];
    yield 'global class' => ['ArrayObject', 'arrayobject'];
  }

  /**
   * Tests telling inspected code from core and vendor code.
   *
   * @param class-string $name
   *   The class, interface or trait.
   * @param bool $drupal_root
   *   Whether to inspect from the real Drupal root rather than the fixture.
   * @param bool $expected
   *   Whether the code is inspected.
   */
  #[DataProvider('dataProviderIsInspected')]
  public function testIsInspected(string $name, bool $drupal_root, bool $expected): void {
    $inspector = $this->createInspector();
    $inspector = $drupal_root ? new ClassInspector($this->createBundleInfo([]), $this->root) : $inspector;

    $this->assertSame($expected, $inspector->isInspected($name));
  }

  /**
   * Data provider for testIsInspected.
   */
  public static function dataProviderIsInspected(): \Iterator {
    yield 'fixture core class' => [CoreEntity::class, FALSE, FALSE];
    yield 'fixture core trait' => [CoreTrait::class, FALSE, FALSE];
    yield 'generated class' => [Story::class, FALSE, TRUE];
    yield 'hand-written trait' => [LegacyFormatTrait::class, FALSE, TRUE];
    yield 'vendor class' => [NodeFinder::class, FALSE, FALSE];
    yield 'internal class' => [\ArrayObject::class, FALSE, FALSE];
    yield 'real core class' => [Node::class, TRUE, FALSE];
    yield 'real custom module class' => [Page::class, TRUE, TRUE];
  }

  /**
   * Tests listing parents, interfaces and traits.
   *
   * @param string $class
   *   The class.
   * @param list<string> $parents
   *   The expected inspected parents.
   * @param list<string> $interfaces
   *   The expected inspected interfaces.
   * @param list<string> $traits
   *   The expected traits.
   */
  #[DataProvider('dataProviderHierarchy')]
  public function testHierarchy(string $class, array $parents, array $interfaces, array $traits): void {
    $inspector = $this->createInspector();

    $this->assertSame($parents, $inspector->parents($class));
    $this->assertSame($interfaces, $inspector->interfaces($class));
    $this->assertSame($traits, $inspector->traits($class));
  }

  /**
   * Data provider for testHierarchy.
   */
  public static function dataProviderHierarchy(): \Iterator {
    yield 'override of a generated class' => [
      SiteStory::class,
      [Story::class, AbstractNode::class],
      [NodeInterface::class, TagsFieldInterface::class, SubtitleFieldInterface::class],
      [StoryLabelTrait::class, SubtitleFieldTrait::class, TagsFieldTrait::class, CoreTrait::class],
    ];
    yield 'generated class without concepts' => [LandingPage::class, [AbstractNode::class], [NodeInterface::class], [CoreTrait::class]];
    yield 'hand-written class on core' => [LegacyStory::class, [], [], [LegacyFormatTrait::class, CoreTrait::class]];
    yield 'core class' => [CoreEntity::class, [], [], [CoreTrait::class]];
  }

  /**
   * Tests listing the methods that read fields.
   *
   * @param class-string $class
   *   The class.
   * @param list<string> $expected
   *   The expected accessors as 'method|field|declarer|module'.
   */
  #[DataProvider('dataProviderAccessors')]
  public function testAccessors(string $class, array $expected): void {
    $accessors = $this->createInspector()->accessors($class);

    $this->assertSame($expected, array_map(self::describe(...), $accessors));
  }

  /**
   * Data provider for testAccessors.
   */
  public static function dataProviderAccessors(): \Iterator {
    $upstream = 'bcg_fixture_upstream';
    $site = 'bcg_fixture_site';
    $legacy = 'bcg_fixture_legacy';

    yield 'override of a generated class' => [SiteStory::class, [
      'getAuthorName|field_fx_author_name|' . Story::class . '|' . $upstream,
      'getHeadline|field_fx_title_text|' . Story::class . '|' . $upstream,
      'getReadingTime|field_fxs_reading_time|' . SiteStory::class . '|' . $site,
      'getStoryLabel|field_fxs_label|' . StoryLabelTrait::class . '|' . $site,
      'getStoryLabel|title|' . StoryLabelTrait::class . '|' . $site,
      'getSubtitle|field_fx_subtitle|' . SubtitleFieldTrait::class . '|' . $upstream,
      'getTagIds|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream,
      'getTags|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream,
      'setAuthorName|field_fx_author_name|' . Story::class . '|' . $upstream,
      'setHeadline|field_fx_title_text|' . Story::class . '|' . $upstream,
      'setReadingTime|field_fxs_reading_time|' . SiteStory::class . '|' . $site,
      'setSubtitle|field_fx_subtitle|' . SubtitleFieldTrait::class . '|' . $upstream,
      'setTags|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream,
    ]];
    yield 'generated class' => [LandingPage::class, [
      'getHero|field_fx_hero|' . LandingPage::class . '|' . $upstream,
      'setHero|field_fx_hero|' . LandingPage::class . '|' . $upstream,
    ]];
    yield 'hand-written class with inline reads' => [LegacyStory::class, [
      'getIntro|field_fx_teaser|' . LegacyFormatTrait::class . '|' . $legacy,
      'getLabels|field_fx_tags|' . LegacyStory::class . '|' . $legacy,
      'getSubtitle|field_fx_subtitle|' . LegacyStory::class . '|' . $legacy,
      'getTags|field_fx_categories|' . LegacyStory::class . '|' . $legacy,
      'getTeaser|field_fx_teaser|' . LegacyFormatTrait::class . '|' . $legacy,
      'getWriter|field_fx_author_name|' . LegacyStory::class . '|' . $legacy,
      'hasFeatured|field_fx_featured|' . LegacyStory::class . '|' . $legacy,
      'setWriter|field_fx_author_name|' . LegacyStory::class . '|' . $legacy,
    ]];
    yield 'core class' => [CoreEntity::class, []];
  }

  /**
   * Tests finding the class or trait that declares a method.
   */
  public function testDeclarer(): void {
    // Prepare.
    $inspector = $this->createInspector();
    $alias = new \ReflectionMethod(LegacyStory::class, 'getIntro');

    // Act and assert.
    $this->assertSame(LegacyFormatTrait::class, $inspector->declarer($alias, [LegacyFormatTrait::class]), 'An alias resolves to the trait method it renames.');
    $this->assertNull($inspector->declarer($alias, []), 'A trait method without its trait in the list has no declarer.');
  }

  /**
   * Tests that accessors are read once per class.
   */
  public function testAccessorsCached(): void {
    // Prepare.
    $inspector = $this->createInspector();

    // Act.
    $first = $inspector->accessors(SiteStory::class);
    $second = $inspector->accessors(SiteStory::class);

    // Assert.
    $this->assertNotEmpty($first);
    $this->assertSame($first, $second);
  }

  /**
   * Describes an accessor as 1 string.
   */
  protected static function describe(AccessorInfo $accessor): string {
    return implode('|', [$accessor->method, $accessor->field, $accessor->declarer, $accessor->module]);
  }

}
