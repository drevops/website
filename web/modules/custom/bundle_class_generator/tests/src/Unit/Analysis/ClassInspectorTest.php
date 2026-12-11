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
   * Tests detecting the generated marker.
   *
   * @param class-string $name
   *   The class, interface or trait.
   * @param bool $expected
   *   Whether it carries the marker.
   */
  #[DataProvider('dataProviderIsGenerated')]
  public function testIsGenerated(string $name, bool $expected): void {
    $this->assertSame($expected, $this->createInspector()->isGenerated($name));
  }

  /**
   * Data provider for testIsGenerated.
   */
  public static function dataProviderIsGenerated(): \Iterator {
    yield 'generated class' => [Story::class, TRUE];
    yield 'generated override' => [SiteStory::class, TRUE];
    yield 'generated interface' => [SubtitleFieldInterface::class, TRUE];
    yield 'generated trait' => [SubtitleFieldTrait::class, TRUE];
    yield 'hand-written interface' => [TagsFieldInterface::class, FALSE];
    yield 'hand-written trait' => [StoryLabelTrait::class, FALSE];
    yield 'hand-written class' => [LegacyStory::class, FALSE];
    yield 'internal class' => [\ArrayObject::class, FALSE];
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
   * @param string $detect
   *   The detection mode.
   * @param list<string> $expected
   *   The expected accessors as 'method|field|declarer|module|how'.
   */
  #[DataProvider('dataProviderAccessors')]
  public function testAccessors(string $class, string $detect, array $expected): void {
    $accessors = $this->createInspector()->accessors($class, $detect);

    $this->assertSame($expected, array_map(self::describe(...), $accessors));
  }

  /**
   * Data provider for testAccessors.
   */
  public static function dataProviderAccessors(): \Iterator {
    $upstream = 'bcg_fixture_upstream';
    $site = 'bcg_fixture_site';
    $legacy = 'bcg_fixture_legacy';

    yield 'override, auto: markers where present, parsing elsewhere' => [SiteStory::class, ClassInspector::DETECT_AUTO, [
      'getAuthorName|field_fx_author_name|' . Story::class . '|' . $upstream . '|marked',
      'getHeadline|field_fx_title_text|' . Story::class . '|' . $upstream . '|marked',
      'getReadingTime|field_fxs_reading_time|' . SiteStory::class . '|' . $site . '|marked',
      'getStoryLabel|field_fxs_label|' . StoryLabelTrait::class . '|' . $site . '|parsed',
      'getStoryLabel|title|' . StoryLabelTrait::class . '|' . $site . '|parsed',
      'getSubtitle|field_fx_subtitle|' . SubtitleFieldTrait::class . '|' . $upstream . '|marked',
      'getTagIds|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream . '|marked',
      'getTags|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream . '|marked',
      'setAuthorName|field_fx_author_name|' . Story::class . '|' . $upstream . '|marked',
      'setHeadline|field_fx_title_text|' . Story::class . '|' . $upstream . '|marked',
      'setReadingTime|field_fxs_reading_time|' . SiteStory::class . '|' . $site . '|marked',
      'setSubtitle|field_fx_subtitle|' . SubtitleFieldTrait::class . '|' . $upstream . '|marked',
      'setTags|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream . '|marked',
    ]];
    yield 'override, markers only' => [SiteStory::class, ClassInspector::DETECT_MARKERS, [
      'getAuthorName|field_fx_author_name|' . Story::class . '|' . $upstream . '|marked',
      'getHeadline|field_fx_title_text|' . Story::class . '|' . $upstream . '|marked',
      'getReadingTime|field_fxs_reading_time|' . SiteStory::class . '|' . $site . '|marked',
      'getSubtitle|field_fx_subtitle|' . SubtitleFieldTrait::class . '|' . $upstream . '|marked',
      'getTagIds|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream . '|marked',
      'getTags|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream . '|marked',
      'setAuthorName|field_fx_author_name|' . Story::class . '|' . $upstream . '|marked',
      'setHeadline|field_fx_title_text|' . Story::class . '|' . $upstream . '|marked',
      'setReadingTime|field_fxs_reading_time|' . SiteStory::class . '|' . $site . '|marked',
      'setSubtitle|field_fx_subtitle|' . SubtitleFieldTrait::class . '|' . $upstream . '|marked',
      'setTags|field_fx_tags|' . TagsFieldTrait::class . '|' . $upstream . '|marked',
    ]];
    yield 'generated class, parsing only' => [LandingPage::class, ClassInspector::DETECT_PARSE, [
      'getHero|field_fx_hero|' . LandingPage::class . '|' . $upstream . '|parsed',
      'setHero|field_fx_hero|' . LandingPage::class . '|' . $upstream . '|parsed',
    ]];
    yield 'hand-written class, auto parses inline reads' => [LegacyStory::class, ClassInspector::DETECT_AUTO, [
      'getSubtitle|field_fx_subtitle|' . LegacyStory::class . '|' . $legacy . '|parsed',
      'getTags|field_fx_categories|' . LegacyStory::class . '|' . $legacy . '|parsed',
      'getTeaser|field_fx_teaser|' . LegacyFormatTrait::class . '|' . $legacy . '|parsed',
      'getWriter|field_fx_author_name|' . LegacyStory::class . '|' . $legacy . '|parsed',
      'hasFeatured|field_fx_featured|' . LegacyStory::class . '|' . $legacy . '|parsed',
      'setWriter|field_fx_author_name|' . LegacyStory::class . '|' . $legacy . '|parsed',
    ]];
    yield 'hand-written class, markers only' => [LegacyStory::class, ClassInspector::DETECT_MARKERS, []];
    yield 'core class' => [CoreEntity::class, ClassInspector::DETECT_PARSE, []];
  }

  /**
   * Tests that accessors are read once per class and detection mode.
   */
  public function testAccessorsCached(): void {
    // Prepare.
    $inspector = $this->createInspector();

    // Act.
    $first = $inspector->accessors(SiteStory::class);
    $second = $inspector->accessors(SiteStory::class, ClassInspector::DETECT_AUTO);
    $parsed = $inspector->accessors(SiteStory::class, ClassInspector::DETECT_PARSE);

    // Assert.
    $this->assertNotEmpty($first);
    $this->assertSame($first, $second);
    $this->assertNotSame($first, $parsed);
    $this->assertFalse($parsed[0]->marked);
  }

  /**
   * Describes an accessor as 1 string.
   */
  protected static function describe(AccessorInfo $accessor): string {
    return implode('|', [$accessor->method, $accessor->field, $accessor->declarer, $accessor->module, $accessor->marked ? 'marked' : 'parsed']);
  }

}
