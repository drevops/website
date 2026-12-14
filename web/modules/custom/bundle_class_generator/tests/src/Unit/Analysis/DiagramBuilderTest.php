<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Analysis;

use Drupal\bcg_fixture_legacy\Entity\Node\LegacyEvent;
use Drupal\bcg_fixture_site\Entity\Node\Story as SiteStory;
use Drupal\bcg_fixture_upstream\Entity\Node\LandingPage;
use Drupal\bundle_class_generator\Analysis\DiagramBuilder;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\InspectorTrait;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests drawing bundle classes with their hierarchy and methods.
 */
#[CoversClass(DiagramBuilder::class)]
#[Group('bundle_class_generator')]
class DiagramBuilderTest extends UnitTestCase {

  use InspectorTrait;

  /**
   * The bundle definitions the diagram is drawn from.
   */
  protected const array BUNDLE_INFO = [
    'node' => [
      'fx_story' => ['label' => '[TEST] Story', 'class' => SiteStory::class],
      'fx_home' => ['label' => '[TEST] Home', 'class' => LandingPage::class],
      'fx_event' => ['label' => '[TEST] Event', 'class' => LegacyEvent::class],
      'fx_plain' => ['label' => '[TEST] Plain'],
    ],
  ];

  /**
   * Tests drawing an ASCII tree of every bundle class.
   */
  public function testAscii(): void {
    // Prepare.
    $expected = implode("\n", [
      'Drupal\bcg_fixture_legacy\Entity\Node\LegacyEvent (node.fx_event)',
      '',
      'Drupal\bcg_fixture_upstream\Entity\Node\LandingPage (node.fx_home)',
      '|-- extends Drupal\bcg_fixture_upstream\Entity\Node\AbstractNode',
      '`-- implements',
      '    `-- Drupal\bcg_fixture_upstream\Entity\Node\NodeInterface',
      '',
      'Drupal\bcg_fixture_site\Entity\Node\Story (node.fx_story)',
      '|-- extends Drupal\bcg_fixture_upstream\Entity\Node\Story',
      '|-- extends Drupal\bcg_fixture_upstream\Entity\Node\AbstractNode',
      '|-- implements',
      '|   |-- Drupal\bcg_fixture_upstream\Entity\Node\NodeInterface',
      '|   |-- Drupal\bcg_fixture_upstream\Entity\Node\TagsFieldInterface',
      '|   `-- Drupal\bcg_fixture_upstream\Entity\SubtitleFieldInterface',
      '|-- uses traits from bcg_fixture_site',
      '|   `-- Drupal\bcg_fixture_site\Entity\Node\StoryLabelTrait',
      '`-- uses traits from bcg_fixture_upstream',
      '    |-- Drupal\bcg_fixture_upstream\Entity\Node\SubtitleFieldTrait',
      '    `-- Drupal\bcg_fixture_upstream\Entity\Node\TagsFieldTrait',
      '',
      '',
    ]);

    // Act.
    $output = new DiagramBuilder($this->createInspector(self::BUNDLE_INFO))->render(['node'], [], [], FALSE, 'ascii');

    // Assert.
    $this->assertSame($expected, $output);
  }

  /**
   * Tests drawing an ASCII tree with methods grouped by declarer.
   */
  public function testAsciiMethods(): void {
    // Prepare.
    $expected = implode("\n", [
      'Drupal\bcg_fixture_site\Entity\Node\Story (node.fx_story)',
      '|-- extends Drupal\bcg_fixture_upstream\Entity\Node\Story',
      '|-- extends Drupal\bcg_fixture_upstream\Entity\Node\AbstractNode',
      '|-- implements',
      '|   |-- Drupal\bcg_fixture_upstream\Entity\Node\NodeInterface',
      '|   |-- Drupal\bcg_fixture_upstream\Entity\Node\TagsFieldInterface',
      '|   `-- Drupal\bcg_fixture_upstream\Entity\SubtitleFieldInterface',
      '|-- uses traits from bcg_fixture_site',
      '|   `-- Drupal\bcg_fixture_site\Entity\Node\StoryLabelTrait',
      '|-- uses traits from bcg_fixture_upstream',
      '|   |-- Drupal\bcg_fixture_upstream\Entity\Node\SubtitleFieldTrait',
      '|   `-- Drupal\bcg_fixture_upstream\Entity\Node\TagsFieldTrait',
      '|-- methods of Drupal\bcg_fixture_site\Entity\Node\Story',
      '|   |-- getReadingTime()',
      '|   `-- setReadingTime()',
      '|-- methods of Drupal\bcg_fixture_site\Entity\Node\StoryLabelTrait',
      '|   `-- getStoryLabel()',
      '|-- methods of Drupal\bcg_fixture_upstream\Entity\Node\Story',
      '|   |-- getAuthorName()',
      '|   |-- getHeadline()',
      '|   |-- setAuthorName()',
      '|   `-- setHeadline()',
      '|-- methods of Drupal\bcg_fixture_upstream\Entity\Node\SubtitleFieldTrait',
      '|   |-- getSubtitle()',
      '|   `-- setSubtitle()',
      '`-- methods of Drupal\bcg_fixture_upstream\Entity\Node\TagsFieldTrait',
      '    |-- getTagIds()',
      '    |-- getTags()',
      '    `-- setTags()',
      '',
      '',
    ]);

    // Act.
    $output = new DiagramBuilder($this->createInspector(self::BUNDLE_INFO))->render(['node'], ['fx_story'], [], TRUE, 'ascii');

    // Assert.
    $this->assertSame($expected, $output);
  }

  /**
   * Tests keeping only the classes, interfaces and traits of some modules.
   *
   * @param list<string> $modules
   *   The modules to keep.
   * @param string $expected
   *   The expected diagram.
   */
  #[DataProvider('dataProviderModuleFilter')]
  public function testModuleFilter(array $modules, string $expected): void {
    $output = new DiagramBuilder($this->createInspector(self::BUNDLE_INFO))->render(['node'], [], $modules, FALSE, 'ascii');

    $this->assertSame($expected, $output);
  }

  /**
   * Data provider for testModuleFilter.
   */
  public static function dataProviderModuleFilter(): \Iterator {
    yield 'upstream module' => [
      ['bcg_fixture_upstream'],
      implode("\n", [
        'Drupal\bcg_fixture_upstream\Entity\Node\LandingPage (node.fx_home)',
        '|-- extends Drupal\bcg_fixture_upstream\Entity\Node\AbstractNode',
        '`-- implements',
        '    `-- Drupal\bcg_fixture_upstream\Entity\Node\NodeInterface',
        '',
        '',
      ]),
    ];
    yield 'site module' => [
      ['bcg_fixture_site'],
      implode("\n", [
        'Drupal\bcg_fixture_site\Entity\Node\Story (node.fx_story)',
        '`-- uses traits from bcg_fixture_site',
        '    `-- Drupal\bcg_fixture_site\Entity\Node\StoryLabelTrait',
        '',
        '',
      ]),
    ];
    yield 'module without bundle classes' => [['[TEST] none'], ''];
  }

  /**
   * Tests drawing a Mermaid class diagram with methods.
   */
  public function testMermaidMethods(): void {
    // Prepare.
    $expected = implode("\n", [
      'classDiagram',
      '  class Drupal_bcg_fixture_upstream_Entity_Node_LandingPage["LandingPage"] {',
      '    <<node.fx_home>>',
      '    +getHero()',
      '    +setHero()',
      '  }',
      '  class Drupal_bcg_fixture_upstream_Entity_Node_AbstractNode["AbstractNode"] {',
      '    <<bcg_fixture_upstream>>',
      '  }',
      '  class Drupal_bcg_fixture_upstream_Entity_Node_NodeInterface["NodeInterface"] {',
      '    <<interface>>',
      '  }',
      '  Drupal_bcg_fixture_upstream_Entity_Node_AbstractNode <|-- Drupal_bcg_fixture_upstream_Entity_Node_LandingPage',
      '  Drupal_bcg_fixture_upstream_Entity_Node_NodeInterface <|.. Drupal_bcg_fixture_upstream_Entity_Node_LandingPage',
      '',
    ]);

    // Act.
    $output = new DiagramBuilder($this->createInspector(self::BUNDLE_INFO))->render(['node'], ['fx_home'], [], TRUE, 'mermaid');

    // Assert.
    $this->assertSame($expected, $output);
  }

  /**
   * Tests that shared parents and repeated classes are drawn once.
   */
  public function testMermaidShared(): void {
    // Prepare.
    $bundle_info = self::BUNDLE_INFO;
    $bundle_info['node']['fx_story_copy'] = ['label' => '[TEST] Story copy', 'class' => SiteStory::class];
    $abstract = 'Drupal_bcg_fixture_upstream_Entity_Node_AbstractNode';
    $site = 'Drupal_bcg_fixture_site_Entity_Node_Story';
    $upstream = 'Drupal_bcg_fixture_upstream_Entity_Node_Story';

    // Act.
    $output = new DiagramBuilder($this->createInspector($bundle_info))->render(['node'], [], [], FALSE, 'mermaid');

    // Assert.
    $this->assertStringStartsWith("classDiagram\n  class Drupal_bcg_fixture_legacy_Entity_Node_LegacyEvent[\"LegacyEvent\"] {\n    <<node.fx_event>>\n  }\n", $output);
    $this->assertSame(1, substr_count($output, '  class ' . $abstract . '["AbstractNode"] {'));
    $this->assertSame(1, substr_count($output, '  class ' . $site . '["Story"] {'));
    $this->assertSame(1, substr_count($output, '  ' . $upstream . ' <|-- ' . $site . "\n"));
    $this->assertSame(1, substr_count($output, '  ' . $site . ' ..> Drupal_bcg_fixture_site_Entity_Node_StoryLabelTrait : uses' . "\n"));
    $this->assertStringContainsString('  ' . $abstract . ' <|-- ' . $upstream . "\n", $output);
    $this->assertStringContainsString('  ' . $abstract . ' <|-- Drupal_bcg_fixture_upstream_Entity_Node_LandingPage' . "\n", $output);
    $this->assertStringContainsString('  Drupal_bcg_fixture_upstream_Entity_SubtitleFieldInterface <|.. ' . $site . "\n", $output);
    $this->assertStringContainsString("  class Drupal_bcg_fixture_upstream_Entity_Node_TagsFieldTrait[\"TagsFieldTrait\"] {\n    <<trait>>\n  }\n", $output);
    $this->assertStringNotContainsString('<<node.fx_story_copy>>', $output);
    $this->assertStringNotContainsString('+', $output);
  }

}
