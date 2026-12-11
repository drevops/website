<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Scheme;

use Drupal\ct_entity\Entity\Node\BannerContentFieldInterface;
use Drupal\bundle_class_generator\Generator\FileResult;
use Drupal\bundle_class_generator\Generator\Generator;
use Drupal\bundle_class_generator\Plan\Accessor;
use Drupal\bundle_class_generator\Plan\Concept;
use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\Plan;
use Drupal\bundle_class_generator\Plan\PlanResolver;
use Drupal\bundle_class_generator\Plan\ResolvedConcept;
use Drupal\bundle_class_generator\Scheme\ConceptTraitScheme;
use Drupal\bundle_class_generator\Scheme\GeneratedFile;
use Drupal\bundle_class_generator\Scheme\Imports;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\bundle_class_generator\Unit\Fixtures\HandWrittenTrait;
use Drupal\Tests\bundle_class_generator\Unit\Traits\PlanFixtureTrait;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the concept trait scheme from a resolved plan to rendered files.
 */
#[CoversClass(ConceptTraitScheme::class)]
#[CoversClass(Imports::class)]
#[CoversClass(Generator::class)]
#[Group('bundle_class_generator')]
class ConceptTraitSchemeTest extends UnitTestCase {

  use PlanFixtureTrait;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    vfsStream::setup('root', NULL, ['ct_entity' => [], 'do_entity' => [], 'bare' => []]);
  }

  /**
   * Tests an accessor uses the alias of a class that clashes with a local one.
   */
  public function testAccessorUsesImportAlias(): void {
    // Prepare.
    $imports = new Imports('Drupal\ct_entity\Entity\Paragraph', ['ImageItem']);
    $accessor = new Accessor(self::field('paragraph.field_p_photo', 'image', ['card']), 'Photo', 'image');

    // Act.
    $variables = new \ReflectionMethod(ConceptTraitScheme::class, 'accessorVariables')->invoke(new ConceptTraitScheme(), $accessor, $imports, TRUE);

    // Assert.
    $this->assertSame(['ImageItem' => 'UpstreamImageItem', 'FileInterface' => 'FileInterface'], $variables['names']);
    $this->assertContains('Drupal\image\Plugin\Field\FieldType\ImageItem as UpstreamImageItem', $imports->lines());
  }

  /**
   * Tests the scheme description.
   */
  public function testDescribe(): void {
    // Prepare.
    $scheme = new ConceptTraitScheme();

    // Assert.
    $this->assertSame('concept_trait', $scheme->id());
    $this->assertSame('concept_trait', $scheme->templateDirectory());
    $this->assertStringStartsWith('An abstract class per entity type;', $scheme->description());
  }

  /**
   * Tests converting a namespace to a path.
   */
  #[DataProvider('dataProviderPath')]
  public function testPath(string $namespace, string $expected): void {
    // Act.
    $path = ConceptTraitScheme::path('ct_entity', $namespace, 'Page');

    // Assert.
    $this->assertSame($expected, $path);
  }

  /**
   * Data provider for testPath.
   */
  public static function dataProviderPath(): \Iterator {
    yield 'module root' => ['Drupal\ct_entity', 'src/Page.php'];
    yield 'sub-namespace' => ['Drupal\ct_entity\Entity', 'src/Entity/Page.php'];
    yield 'nested sub-namespace' => ['Drupal\ct_entity\Entity\Node', 'src/Entity/Node/Page.php'];
  }

  /**
   * Tests a namespace outside the module is refused.
   */
  #[DataProvider('dataProviderPathOutsideModule')]
  public function testPathOutsideModule(string $namespace): void {
    // Assert.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage(sprintf('Namespace %s is outside the ct_entity module.', $namespace));

    // Act.
    ConceptTraitScheme::path('ct_entity', $namespace, 'Page');
  }

  /**
   * Data provider for testPathOutsideModule.
   */
  public static function dataProviderPathOutsideModule(): \Iterator {
    yield 'other module' => ['Drupal\do_entity\Entity'];
    yield 'module name prefix' => ['Drupal\ct_entity_extra\Entity'];
  }

  /**
   * Tests the name of a concept interface.
   */
  #[DataProvider('dataProviderInterfaceName')]
  public function testInterfaceName(string $scope, bool $resolved, string $expected): void {
    // Prepare.
    $layer = self::layer('ct_entity', ['node' => [], 'paragraph' => []]);
    $concept = self::concept('BannerContent', $scope, []);
    $concept = $resolved ? new ResolvedConcept($concept, 'ct_entity', FALSE, []) : $concept;

    // Act.
    $name = ConceptTraitScheme::interfaceName($layer, $concept);

    // Assert.
    $this->assertSame($expected, $name);
  }

  /**
   * Data provider for testInterfaceName.
   */
  public static function dataProviderInterfaceName(): \Iterator {
    yield 'shared concept' => [Concept::SHARED, FALSE, 'Drupal\ct_entity\Entity\BannerContentFieldInterface'];
    yield 'entity type concept' => ['paragraph', FALSE, 'Drupal\ct_entity\Entity\Paragraph\BannerContentFieldInterface'];
    yield 'resolved concept' => ['node', TRUE, BannerContentFieldInterface::class];
  }

  /**
   * Tests the files of a 2-layer plan and what they render to.
   */
  public function testTwoLayerScheme(): void {
    // Prepare.
    $layers = new PlanResolver()->resolve(self::twoLayerPlan(), self::twoLayerRegistries());
    $scheme = new ConceptTraitScheme();

    // Act.
    $files = $scheme->files($layers);
    $results = new Generator()->compare($scheme, $files, ['ct_entity' => vfsStream::url('root/ct_entity'), 'do_entity' => vfsStream::url('root/do_entity')]);

    // Assert.
    $this->assertSame([
      'ct_entity:src/Entity/FieldTrait.php:scaffold',
      'ct_entity:src/Entity/BundleGuardTrait.php:scaffold',
      'ct_entity:src/Entity/Node/NodeInterface.php:scaffold',
      'ct_entity:src/Entity/Node/AbstractNode.php:scaffold',
      'ct_entity:src/Entity/Paragraph/ParagraphInterface.php:scaffold',
      'ct_entity:src/Entity/Paragraph/AbstractParagraph.php:scaffold',
      'ct_entity:src/Entity/Node/SummaryFieldInterface.php:',
      'ct_entity:src/Entity/Node/SummaryFieldTrait.php:',
      'ct_entity:src/Entity/HeadingFieldInterface.php:',
      'ct_entity:src/Entity/Node/HeadingFieldTrait.php:',
      'ct_entity:src/Entity/Paragraph/HeadingFieldTrait.php:',
      'ct_entity:src/Entity/Node/TagsFieldInterface.php:',
      'ct_entity:src/Entity/Node/TagsFieldTrait.php:',
      'ct_entity:src/Entity/Node/Event.php:',
      'ct_entity:src/Entity/Node/Landing.php:',
      'ct_entity:src/Entity/Node/Page.php:',
      'ct_entity:src/Entity/Paragraph/Card.php:',
      'ct_entity:src/Entity/Paragraph/Teaser.php:',
      'ct_entity:src/Hook/EntityBundleInfoAlterHook.php:',
      'ct_entity:tests/src/Unit/CtEntityFieldAccessorTest.php:',
      'do_entity:src/Entity/Node/Page.php:',
      'do_entity:src/Entity/Node/Project.php:',
      'do_entity:tests/src/Unit/DoEntityFieldAccessorTest.php:',
    ], array_map(static fn(GeneratedFile $file): string => $file->module . ':' . $file->path . ':' . ($file->scaffold ? 'scaffold' : ''), $files));

    $rendered = [];

    foreach ($results as $result) {
      $this->assertSame(FileResult::CREATED, $result->status, $result->path);
      $this->assertPhpParses($result->new, $result->module . '/' . $result->path);
      $rendered[$result->module . '/' . $result->path] = $result->new;
    }

    foreach (self::twoLayerSnippets() as $path => [$contains, $excludes]) {
      foreach ($contains as $snippet) {
        $this->assertStringContainsString($snippet, $rendered[$path], $path);
      }

      foreach ($excludes as $snippet) {
        $this->assertStringNotContainsString($snippet, $rendered[$path], $path);
      }
    }
  }

  /**
   * Lists snippets the rendered files of the 2-layer plan contain or omit.
   *
   * @return array<string, array{0: list<string>, 1: list<string>}>
   *   Snippets the file contains, then snippets it omits, keyed by path.
   */
  protected static function twoLayerSnippets(): array {
    return [
      'ct_entity/src/Entity/Node/NodeInterface.php' => [
        ['namespace Drupal\ct_entity\Entity\Node;', 'use Drupal\node\NodeInterface as UpstreamNodeInterface;', ' * Defines a content item backed by a bundle class.', 'interface NodeInterface extends UpstreamNodeInterface {'],
        [],
      ],
      'ct_entity/src/Entity/Node/AbstractNode.php' => [
        ['use Drupal\ct_entity\Entity\BundleGuardTrait;', 'use Drupal\ct_entity\Entity\FieldTrait;', 'use Drupal\node\Entity\Node;', 'abstract class AbstractNode extends Node implements NodeInterface {'],
        ['use Drupal\ct_entity\Entity\Node\NodeInterface;'],
      ],
      'ct_entity/src/Entity/Paragraph/ParagraphInterface.php' => [
        ['use Drupal\paragraphs\ParagraphInterface as UpstreamParagraphInterface;', ' * Defines a paragraph backed by a bundle class.'],
        [],
      ],
      'ct_entity/src/Entity/Node/SummaryFieldTrait.php' => [
        [" * Implements SummaryFieldInterface by reading 'field_n_summary'.", 'use Drupal\bundle_class_generator\Attribute\ReadsField;'],
        [],
      ],
      'ct_entity/src/Entity/HeadingFieldInterface.php' => [
        [' * Defines the heading fields of content items and paragraphs.', 'public function getHeading(): ?string;'],
        [],
      ],
      'ct_entity/src/Entity/Paragraph/HeadingFieldTrait.php' => [
        [' * Implements \Drupal\ct_entity\Entity\HeadingFieldInterface by reading', "#[ReadsField('field_p_heading')]"],
        [],
      ],
      'ct_entity/src/Entity/Node/TagsFieldInterface.php' => [
        [' * @return \Drupal\taxonomy\TermInterface[]', 'public function getTagIds(): array;'],
        ['use Drupal\taxonomy\TermInterface;'],
      ],
      'ct_entity/src/Entity/Node/TagsFieldTrait.php' => [
        ['use Drupal\taxonomy\TermInterface;', 'static fn(mixed $entity): bool => $entity instanceof TermInterface);'],
        [],
      ],
      'ct_entity/src/Entity/Node/Page.php' => [
        [
          'use Drupal\node\NodeInterface as UpstreamNodeInterface;',
          'use Drupal\Tests\bundle_class_generator\Unit\Fixtures\HandWrittenTrait;',
          'class Page extends AbstractNode implements HeadingFieldInterface, LegacyFieldInterface, SummaryFieldInterface, TagsFieldInterface {',
          '  use HandWrittenTrait;',
          '  use LegacyFieldTrait;',
          "  public const string BUNDLE = 'page';",
          'public function getParentPage(): ?UpstreamNodeInterface {',
          'public function getImage(): ?ImageItem {',
        ],
        ['#[Bundle('],
      ],
      'ct_entity/src/Entity/Node/Landing.php' => [
        ["class Landing extends AbstractNode {\n\n  /**\n   * {@inheritdoc}\n   */\n  public const string BUNDLE = 'landing';\n\n}\n"],
        ['use '],
      ],
      'ct_entity/src/Hook/EntityBundleInfoAlterHook.php' => [
        ["    'node' => [\n      Event::class,\n      Landing::class,\n      Page::class,\n    ],\n    'paragraph' => [\n      Card::class,\n      Teaser::class,\n    ],", 'use Drupal\Core\Hook\Attribute\Hook;', 'use Drupal\ct_entity\Entity\Paragraph\Card;'],
        [],
      ],
      'ct_entity/tests/src/Unit/CtEntityFieldAccessorTest.php' => [
        ['#[CoversClass(NodeEvent::class)]', '#[CoversClass(NodePage::class)]', '#[CoversClass(ParagraphCard::class)]', 'use Drupal\file\FileInterface;', "'getTagIds'", "'field_n_heading'"],
        ['#[CoversClass(NodeLanding::class)]', "'field_n_legacy'", '#[CoversClass(ParagraphTeaser::class)]'],
      ],
      'do_entity/src/Entity/Node/Page.php' => [
        ['#[Bundle(', 'use Drupal\ct_entity\Entity\Node\Page as CtEntityPage;', 'class Page extends CtEntityPage {', 'public function getClient(): ?string {'],
        ['BUNDLE = '],
      ],
      'do_entity/src/Entity/Node/Project.php' => [
        [
          '#[Bundle(',
          'use Drupal\ct_entity\Entity\HeadingFieldInterface;',
          'use Drupal\ct_entity\Entity\Node\AbstractNode;',
          'class Project extends AbstractNode implements HeadingFieldInterface, SummaryFieldInterface {',
          "public const string BUNDLE = 'project';",
          'public function getRating(): ?int {',
        ],
        [],
      ],
      'do_entity/tests/src/Unit/DoEntityFieldAccessorTest.php' => [
        ['#[CoversClass(NodePage::class)]', '#[CoversClass(NodeProject::class)]', "#[Group('do_entity')]"],
        ["'field_n_heading'"],
      ],
    ];
  }

  /**
   * Tests a layer without accessors gets no test file.
   *
   * @param string $registration
   *   The registration of the layer.
   * @param list<string> $empty_bundles
   *   The bundles of the source.
   * @param list<string> $expected
   *   The expected file paths.
   */
  #[DataProvider('dataProviderSingleLayerFiles')]
  public function testSingleLayerFiles(string $registration, array $empty_bundles, array $expected): void {
    // Prepare.
    $layer = self::layer('bare', ['paragraph' => []], ['registration' => $registration]);
    $layers = new PlanResolver()->resolve(new Plan('concept_trait', [$layer]), ['bare' => self::registry([self::paragraphType()], [], $empty_bundles)]);
    $scheme = new ConceptTraitScheme();

    // Act.
    $files = $scheme->files($layers);
    $results = new Generator()->compare($scheme, $files, ['bare' => vfsStream::url('root/bare')]);

    // Assert.
    $this->assertSame($expected, array_map(static fn(GeneratedFile $file): string => $file->path, $files));

    foreach ($results as $result) {
      $this->assertPhpParses($result->new, $result->path);
    }
  }

  /**
   * Data provider for testSingleLayerFiles.
   */
  public static function dataProviderSingleLayerFiles(): \Iterator {
    $scaffolds = ['src/Entity/FieldTrait.php', 'src/Entity/BundleGuardTrait.php', 'src/Entity/Paragraph/ParagraphInterface.php', 'src/Entity/Paragraph/AbstractParagraph.php'];

    yield 'fill-in layer with a bundle' => [Layer::REGISTRATION_FILL_IN, ['paragraph.divider'], [...$scaffolds, 'src/Entity/Paragraph/Divider.php', 'src/Hook/EntityBundleInfoAlterHook.php']];
    yield 'fill-in layer without bundles' => [Layer::REGISTRATION_FILL_IN, [], $scaffolds];
    yield 'attribute layer' => [Layer::REGISTRATION_ATTRIBUTE, ['paragraph.divider'], [...$scaffolds, 'src/Entity/Paragraph/Divider.php']];
  }

  /**
   * Asserts PHP code parses.
   */
  protected function assertPhpParses(string $code, string $message = ''): void {
    try {
      $this->assertNotEmpty(token_get_all($code, TOKEN_PARSE));
    }
    catch (\ParseError $error) {
      $this->fail(sprintf('%s does not parse: %s on line %d.', $message, $error->getMessage(), $error->getLine()));
    }

    $this->addToAssertionCount(1);
  }

  /**
   * Builds a plan with an upstream fill-in layer and a site attribute layer.
   */
  protected static function twoLayerPlan(): Plan {
    return new Plan('concept_trait', [
      self::layer('ct_entity', ['node' => ['field_n_'], 'paragraph' => ['field_p_']], [
        'concepts' => [
          'Summary' => self::concept('Summary', 'node', ['Summary' => ['node' => 'field_n_summary']]),
          'Heading' => self::concept('Heading', Concept::SHARED, ['Heading' => ['paragraph' => 'field_p_heading', 'node' => 'field_n_heading']]),
          'Tags' => self::concept('Tags', 'node', ['Tags' => ['node' => 'field_n_tags']]),
          'Legacy' => self::concept('Legacy', 'node', ['Legacy' => ['node' => 'field_n_legacy']]),
        ],
        'manual' => ['Legacy'],
        'idGetters' => ['field_n_tags' => 'TagIds'],
        'traits' => ['node.page' => [HandWrittenTrait::class]],
      ]),
      self::layer('do_entity', ['node' => ['field_n_', 'field_do_']], ['registration' => Layer::REGISTRATION_ATTRIBUTE]),
    ]);
  }

  /**
   * Builds the registries of the 2-layer plan.
   *
   * @return array<string, \Drupal\bundle_class_generator\Registry\FieldRegistry>
   *   The registries, keyed by module.
   */
  protected static function twoLayerRegistries(): array {
    $upstream = [
      self::field('node.field_n_summary', 'string_long', ['event', 'page']),
      self::field('node.field_n_heading', 'string', ['event', 'page']),
      self::field('node.field_n_tags', 'entity_reference', ['event', 'page'], -1, TermInterface::class),
      self::field('node.field_n_legacy', 'string', ['event', 'page']),
      self::field('node.field_n_parent_page', 'entity_reference', ['page'], 1, NodeInterface::class),
      self::field('node.field_n_image', 'image', ['page']),
      self::field('paragraph.field_p_heading', 'string', ['card', 'teaser']),
    ];

    $site = [
      self::field('node.field_n_summary', 'string_long', ['event', 'page', 'project']),
      self::field('node.field_n_heading', 'string', ['event', 'page', 'project']),
      self::field('node.field_n_tags', 'entity_reference', ['event', 'page'], -1, TermInterface::class),
      self::field('node.field_n_legacy', 'string', ['event', 'page']),
      self::field('node.field_n_parent_page', 'entity_reference', ['page'], 1, NodeInterface::class),
      self::field('node.field_n_image', 'image', ['page']),
      self::field('node.field_do_client', 'string', ['page']),
      self::field('node.field_do_rating', 'integer', ['project']),
    ];

    return [
      'ct_entity' => self::registry([self::nodeType(), self::paragraphType()], $upstream, ['node.landing']),
      'do_entity' => self::registry([self::nodeType()], $site),
    ];
  }

}
