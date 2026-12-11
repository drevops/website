<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Generator;

use Drupal\node\Entity\Node;
use Drupal\ct_entity\Entity\FieldTrait;
use Drupal\ct_entity\Entity\BundleGuardTrait;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\EntityReferenceFieldItemListInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\node\NodeInterface;
use Drupal\ct_entity\Entity\Node\Page;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\taxonomy\TermInterface;
use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\user\UserInterface;
use Drupal\link\LinkItemInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\file\FileInterface;
use Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\bundle_class_generator\Generator\Generator;
use Drupal\bundle_class_generator\Scheme\ConceptTraitScheme;
use Drupal\bundle_class_generator\Scheme\GeneratedFile;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Twig\Error\RuntimeError;

/**
 * Tests each template renders the expected PHP from known variables.
 *
 * Set UPDATE_FIXTURES=1 to rewrite the expected files from the templates.
 */
#[CoversClass(Generator::class)]
#[Group('bundle_class_generator')]
class TemplateFixtureTest extends UnitTestCase {

  /**
   * The directory holding the expected output.
   */
  protected const string EXPECTED_DIRECTORY = __DIR__ . '/../../../fixtures/templates/expected';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    vfsStream::setup('root', NULL, ['ct_entity' => []]);
  }

  /**
   * Tests a template renders its expected fixture.
   *
   * @param string $template
   *   The template, relative to the scheme template directory.
   * @param array<string, mixed> $variables
   *   The template variables.
   * @param string $fixture
   *   The expected file name, without the '.php.txt' suffix.
   */
  #[DataProvider('dataProviderTemplate')]
  public function testTemplate(string $template, array $variables, string $fixture): void {
    // Prepare.
    $expected_file = self::EXPECTED_DIRECTORY . '/' . $fixture . '.php.txt';

    // Act.
    $actual = $this->render($template, $variables);

    // Assert.
    if (getenv('UPDATE_FIXTURES')) {
      file_put_contents($expected_file, $actual);
    }

    $this->assertFileExists($expected_file);
    $this->assertSame(file_get_contents($expected_file), $actual);
    $this->assertPhpParses($actual);
    $this->assertTrue(Generator::isGenerated($actual) || str_starts_with($template, 'scaffold/'), 'Every non-scaffold file carries the generated marker.');
  }

  /**
   * Data provider for testTemplate.
   */
  public static function dataProviderTemplate(): \Iterator {
    yield 'concept interface with every kind' => [
      'concept-interface.php.twig',
      [
        'namespace' => 'Drupal\ct_entity\Entity',
        'imports' => [DrupalDateTime::class, DateRangeItem::class, FileInterface::class, ImageItem::class, LinkItemInterface::class, 'Drupal\node\NodeInterface as UpstreamNodeInterface', UserInterface::class],
        'description' => 'example',
        'entity_words' => ['content items', 'paragraphs'],
        'name' => 'Example',
        'accessors' => self::allAccessors(),
      ],
      'concept-interface',
    ];

    yield 'concept trait with every kind' => [
      'concept-trait.php.twig',
      [
        'namespace' => 'Drupal\ct_entity\Entity\Node',
        'imports' => [ReadsField::class, DrupalDateTime::class, DateRangeItem::class, FileInterface::class, ImageItem::class, LinkItemInterface::class, 'Drupal\node\NodeInterface as UpstreamNodeInterface', TermInterface::class, UserInterface::class],
        'description' => 'example',
        'entity_words' => 'content items',
        'interface' => '\Drupal\ct_entity\Entity\ExampleFieldInterface',
        'fields' => array_map(static fn(array $accessor): string => "'" . $accessor['field'] . "'", self::allAccessors()),
        'name' => 'Example',
        'accessors' => self::allAccessors(),
      ],
      'concept-trait',
    ];

    yield 'bundle class with attribute and every kind' => [
      'bundle-class.php.twig',
      self::bundleClassVariables([
        'imports' => [ReadsField::class, DrupalDateTime::class, Bundle::class, SummaryFieldInterface::class, DateRangeItem::class, FileInterface::class, ImageItem::class, LinkItemInterface::class, 'Drupal\node\NodeInterface as UpstreamNodeInterface', TermInterface::class, UserInterface::class],
        'attribute' => TRUE,
        'interfaces' => ['HeadingFieldInterface', 'SummaryFieldInterface'],
        'traits' => ['HeadingFieldTrait', 'SummaryFieldTrait', 'PageExtraTrait'],
        'accessors' => self::allAccessors(),
      ]),
      'bundle-class-attribute',
    ];

    yield 'bundle class filled in with wrapped interfaces' => [
      'bundle-class.php.twig',
      self::bundleClassVariables([
        'imports' => [ReadsField::class],
        'interfaces' => ['BannerContentFieldInterface', 'BannerFieldInterface', 'ComponentsFieldInterface', 'HideTagsFieldInterface', 'LastUpdatedFieldInterface'],
        'implements_inline' => FALSE,
        'traits' => ['BannerContentFieldTrait', 'BannerFieldTrait', 'ComponentsFieldTrait', 'HideTagsFieldTrait', 'LastUpdatedFieldTrait'],
        'accessors' => [self::accessor('string', 'field_n_client', 'Client', 'Client')],
      ]),
      'bundle-class-fill-in',
    ];

    yield 'bundle class override without members' => [
      'bundle-class.php.twig',
      self::bundleClassVariables([
        'namespace' => 'Drupal\do_entity\Entity\Node',
        'imports' => [Bundle::class, 'Drupal\ct_entity\Entity\Node\Page as CtEntityPage'],
        'attribute' => TRUE,
        'parent' => 'CtEntityPage',
        'bundle' => '',
      ]),
      'bundle-class-override-empty',
    ];

    yield 'bundle class override with methods' => [
      'bundle-class.php.twig',
      self::bundleClassVariables([
        'namespace' => 'Drupal\do_entity\Entity\Node',
        'imports' => [ReadsField::class, 'Drupal\ct_entity\Entity\Node\Page as CtEntityPage'],
        'parent' => 'CtEntityPage',
        'bundle' => '',
        'accessors' => [self::accessor('int', 'field_do_rating', 'Rating', 'Rating')],
      ]),
      'bundle-class-override-methods',
    ];

    yield 'bundle info alter hook' => [
      'bundle-info-alter-hook.php.twig',
      [
        'namespace' => 'Drupal\ct_entity\Hook',
        'imports' => [Hook::class, Page::class, 'Drupal\ct_entity\Entity\Paragraph\Card', 'Drupal\ct_entity\Entity\Paragraph\Page as ParagraphPage'],
        'module' => 'ct_entity',
        'class_map' => ['node' => ['Page'], 'paragraph' => ['Card', 'ParagraphPage']],
      ],
      'bundle-info-alter-hook',
    ];

    yield 'accessor test with every kind' => [
      'accessor-test.php.twig',
      [
        'namespace' => 'Drupal\Tests\ct_entity\Unit',
        'imports' => ['Drupal\ct_entity\Entity\Node\Page as NodePage', NodeInterface::class, TermInterface::class, UserInterface::class],
        'module' => 'ct_entity',
        'class_name' => 'CtEntityFieldAccessorTest',
        'covers' => ['NodePage'],
        'rows' => array_map(static fn(array $accessor): array => ['alias' => 'NodePage', 'target' => $accessor['target'] === '' ? '' : (string) preg_replace('/^Upstream/', '', $accessor['target']), 'a' => $accessor], self::allAccessors()),
      ],
      'accessor-test',
    ];

    yield 'accessor test with values only' => [
      'accessor-test.php.twig',
      [
        'namespace' => 'Drupal\Tests\do_entity\Unit',
        'imports' => ['Drupal\do_entity\Entity\Node\Page as NodePage', 'Drupal\do_entity\Entity\Node\Project as NodeProject'],
        'module' => 'do_entity',
        'class_name' => 'DoEntityFieldAccessorTest',
        'covers' => ['NodePage', 'NodeProject'],
        'rows' => [
          ['alias' => 'NodePage', 'target' => '', 'a' => self::accessor('string', 'field_do_client', 'Client', 'Client')],
          ['alias' => 'NodeProject', 'target' => '', 'a' => self::accessor('int', 'field_do_rating', 'Rating', 'Rating')],
        ],
      ],
      'accessor-test-values',
    ];

    yield 'field trait scaffold' => [
      'scaffold/field-trait.php.twig',
      [
        'namespace' => 'Drupal\ct_entity\Entity',
        'imports' => [DrupalDateTime::class, EntityInterface::class, EntityReferenceFieldItemListInterface::class, FieldItemListInterface::class, DateTimeItemInterface::class, LinkItemInterface::class],
      ],
      'scaffold-field-trait',
    ];

    yield 'bundle guard trait scaffold' => [
      'scaffold/bundle-guard-trait.php.twig',
      ['namespace' => 'Drupal\ct_entity\Entity', 'imports' => []],
      'scaffold-bundle-guard-trait',
    ];

    yield 'entity interface scaffold' => [
      'scaffold/entity-interface.php.twig',
      [
        'namespace' => 'Drupal\ct_entity\Entity\Node',
        'imports' => ['Drupal\node\NodeInterface as UpstreamNodeInterface'],
        'label' => 'content item',
        'name' => 'NodeInterface',
        'core_interface' => 'UpstreamNodeInterface',
      ],
      'scaffold-entity-interface',
    ];

    yield 'abstract base scaffold' => [
      'scaffold/abstract-base.php.twig',
      [
        'namespace' => 'Drupal\ct_entity\Entity\Node',
        'imports' => [BundleGuardTrait::class, FieldTrait::class, Node::class],
        'label' => 'content item',
        'name' => 'AbstractNode',
        'core_class' => 'Node',
        'interface' => 'NodeInterface',
      ],
      'scaffold-abstract-base',
    ];
  }

  /**
   * Tests every accessor kind renders valid code in every mode.
   *
   * @param string $template
   *   The template rendering the mode.
   * @param array<string, mixed> $variables
   *   The template variables.
   * @param list<string> $expected
   *   Snippets the code contains.
   */
  #[DataProvider('dataProviderAccessorKind')]
  public function testAccessorKind(string $template, array $variables, array $expected): void {
    // Act.
    $actual = $this->render($template, $variables);

    // Assert.
    $this->assertPhpParses($actual);

    foreach ($expected as $snippet) {
      $this->assertStringContainsString($snippet, $actual);
    }
  }

  /**
   * Data provider for testAccessorKind.
   */
  public static function dataProviderAccessorKind(): \Iterator {
    $imports = [ReadsField::class, DrupalDateTime::class, DateRangeItem::class, FileInterface::class, ImageItem::class, LinkItemInterface::class, 'Drupal\node\NodeInterface as UpstreamNodeInterface', TermInterface::class, UserInterface::class];

    foreach (self::allAccessors() as $accessor) {
      $label = $accessor['kind'] . ' ' . $accessor['field'];
      $getter = 'public function get' . $accessor['method'] . '(';
      $setter = 'public function set' . $accessor['method'] . '(';
      $ids = $accessor['id_getter'] ? ['public function get' . $accessor['id_getter'] . '(): array'] : [];
      $reads = "#[ReadsField('" . $accessor['field'] . "')]";

      yield $label . ' declaration' => [
        'concept-interface.php.twig',
        ['namespace' => 'Drupal\ct_entity\Entity', 'imports' => $imports, 'description' => 'example', 'entity_words' => ['content items'], 'name' => 'Example', 'accessors' => [$accessor]],
        [$getter, $setter, ...$ids],
      ];

      yield $label . ' implementation' => [
        'concept-trait.php.twig',
        ['namespace' => 'Drupal\ct_entity\Entity\Node', 'imports' => $imports, 'description' => 'example', 'entity_words' => 'content items', 'interface' => 'ExampleFieldInterface', 'fields' => ["'" . $accessor['field'] . "'"], 'name' => 'Example', 'accessors' => [$accessor]],
        [$reads, $getter, $setter, ...$ids],
      ];

      yield $label . ' method' => [
        'bundle-class.php.twig',
        self::bundleClassVariables(['imports' => $imports, 'accessors' => [$accessor]]),
        [$reads, $getter, $setter, ...$ids],
      ];
    }
  }

  /**
   * Tests a long label falls back to a generic summary line.
   */
  public function testLongLabelSummary(): void {
    // Act.
    $actual = $this->render('concept-interface.php.twig', ['namespace' => 'Drupal\ct_entity\Entity', 'imports' => [], 'description' => 'example', 'entity_words' => ['content items'], 'name' => 'Example', 'accessors' => [self::accessor('string', 'field_long', 'LongLabel', str_repeat('Long ', 14))]]);

    // Assert.
    $this->assertStringContainsString("   * Gets the value.\n", $actual);
    $this->assertStringContainsString("   * Sets the value.\n", $actual);
  }

  /**
   * Tests a single-reference accessor has no target ID getter block.
   */
  public function testEntityIdGetterIsUnsupported(): void {
    // Assert.
    $this->expectException(RuntimeError::class);
    $this->expectExceptionMessage('Block "ids" on template "accessor/entity.twig" does not exist');

    // Act.
    $this->render('concept-interface.php.twig', ['namespace' => 'Drupal\ct_entity\Entity', 'imports' => [], 'description' => 'example', 'entity_words' => ['content items'], 'name' => 'Example', 'accessors' => [self::accessor('entity', 'field_author', 'Author', 'Author', 'AuthorId', 'UserInterface', '\\' . UserInterface::class)]]);
  }

  /**
   * Renders a template of the concept trait scheme through the generator.
   *
   * @param string $template
   *   The template.
   * @param array<string, mixed> $variables
   *   The template variables.
   */
  protected function render(string $template, array $variables): string {
    $results = new Generator()->compare(new ConceptTraitScheme(), [new GeneratedFile('ct_entity', 'src/Rendered.php', $template, $variables)], ['ct_entity' => vfsStream::url('root/ct_entity')]);

    return $results[0]->new;
  }

  /**
   * Asserts PHP code parses.
   */
  protected function assertPhpParses(string $code): void {
    try {
      $this->assertNotEmpty(token_get_all($code, TOKEN_PARSE));
    }
    catch (\ParseError $error) {
      $this->fail(sprintf('The rendered code does not parse: %s on line %d.', $error->getMessage(), $error->getLine()));
    }

    $this->addToAssertionCount(1);
  }

  /**
   * Builds the variables of the bundle class template.
   *
   * @param array<string, mixed> $overrides
   *   Variables replacing the defaults.
   *
   * @return array<string, mixed>
   *   The variables.
   */
  protected static function bundleClassVariables(array $overrides = []): array {
    return $overrides + [
      'namespace' => 'Drupal\ct_entity\Entity\Node',
      'imports' => [],
      'label' => 'Page',
      'bundle_label' => 'content type',
      'attribute' => FALSE,
      'entity_type' => 'node',
      'class_name' => 'Page',
      'parent' => 'AbstractNode',
      'interfaces' => [],
      'implements_inline' => TRUE,
      'traits' => [],
      'bundle' => 'page',
      'accessors' => [],
    ];
  }

  /**
   * Lists an accessor of every kind, and the variants some kinds have.
   *
   * @return list<array<string, mixed>>
   *   The accessor variables.
   */
  protected static function allAccessors(): array {
    return [
      self::accessor('string', 'field_c_title', 'Title', 'Heading'),
      self::accessor('string', 'field_c_long', 'LongLabel', 'A label so long that the summary line of its getter no longer fits'),
      self::accessor('text', 'field_c_body', 'Body', 'Body'),
      self::accessor('strings', 'field_c_keywords', 'Keywords', 'Keywords'),
      self::accessor('int', 'field_c_weight', 'Weight', 'Weight'),
      self::accessor('bool', 'field_c_featured', 'Featured', 'Featured'),
      self::accessor('link', 'field_c_link', 'Link', 'Link'),
      self::accessor('links', 'field_c_links', 'Links', 'Links'),
      self::accessor('date', 'field_c_date', 'Date', 'Date'),
      self::accessor('daterange', 'field_c_period', 'Period', 'Period'),
      self::accessor('image', 'field_c_image', 'Image', 'Image'),
      self::accessor('entity', 'field_c_author', 'Author', 'Author', NULL, 'UserInterface', '\\' . UserInterface::class),
      self::accessor('entity', 'field_c_parent', 'ParentPage', 'Parent page', NULL, 'UpstreamNodeInterface', '\\' . NodeInterface::class),
      self::accessor('entities', 'field_c_topics', 'Topics', 'Topics', NULL, 'TermInterface', '\\' . TermInterface::class),
      self::accessor('entities', 'field_c_related', 'Related', 'Related', 'RelatedIds', 'UpstreamNodeInterface', '\\' . NodeInterface::class),
    ];
  }

  /**
   * Builds the variables of 1 accessor.
   */
  protected static function accessor(string $kind, string $field, string $method, string $label, ?string $id_getter = NULL, string $target = '', string $target_fqcn = ''): array {
    $names = ['DateRangeItem', 'DrupalDateTime', 'FileInterface', 'ImageItem', 'LinkItemInterface'];

    return [
      'names' => array_combine($names, $names),
      'kind' => $kind,
      'field' => $field,
      'label' => "'" . $label . "'",
      'method' => $method,
      'id_getter' => $id_getter,
      'target' => $target,
      'target_fqcn' => $target_fqcn,
    ];
  }

}
