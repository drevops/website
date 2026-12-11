<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/../../../scripts/CtEntityGenerator.php';

/**
 * Tests the generator of the ct_entity field interfaces and bundle classes.
 */
#[Group('ct_entity')]
class CtEntityGeneratorTest extends UnitTestCase {

  /**
   * Tests the committed code matches what the generator writes.
   */
  public function testGeneratedCodeIsCurrent(): void {
    // Prepare.
    $module = dirname(__DIR__, 3);
    $extra = [vfsStream::setup('output')->url()];
    $themes = $this->createMock(ThemeExtensionList::class);
    $themes->method('getPath')->with('civictheme')->willReturn('themes/contrib/civictheme');
    $container = new ContainerBuilder();
    $container->setParameter('app.root', $this->root);
    $container->set('extension.list.theme', $themes);
    \Drupal::setContainer($container);

    // Act.
    ob_start();
    require $module . '/scripts/generate.php';
    $message = (string) ob_get_clean();

    // Assert.
    $this->assertMatchesRegularExpression('/^Generated [1-9]\d* field interfaces and [1-9]\d* bundle classes\.\n$/', $message);
    $generated = $this->readTree($extra[0]);
    $this->assertNotEmpty($generated);

    foreach ($generated as $path => $content) {
      $this->assertFileExists($module . '/' . $path, 'Regenerate ct_entity: the generator writes a file that is not committed.');
      $this->assertSame(file_get_contents($module . '/' . $path), $content, sprintf('Regenerate ct_entity: %s differs from the generated code.', $path));
    }
  }

  /**
   * Tests the files written for concepts, partial matches and plain fields.
   */
  public function testGenerateFromFixtures(): void {
    // Prepare.
    $string = ['type' => 'string', 'cardinality' => 1, 'settings' => []];
    [$source, $output] = $this->fixture([
      // A scalar definition has no label, so the bundle name stands in.
      'node.type.civictheme_page.yml' => 'civictheme_page',
      'paragraphs.paragraphs_type.civictheme_note.yml' => ['label' => '[TEST] Note'],
      'paragraphs.paragraphs_type.civictheme_tip.yml' => ['label' => '[TEST] Tip'],
      'field.storage.node.field_c_n_note.yml' => $string,
      'field.field.node.civictheme_page.field_c_n_note.yml' => ['label' => '[TEST] A label far too long to fit on a single docblock line'],
      'field.storage.paragraph.field_c_p_note_text.yml' => $string,
      'field.field.paragraph.civictheme_note.field_c_p_note_text.yml' => ['label' => '[TEST] Note text'],
      'field.storage.paragraph.field_c_p_flag.yml' => ['type' => 'boolean', 'cardinality' => 1, 'settings' => []],
      'field.field.paragraph.civictheme_note.field_c_p_flag.yml' => [],
      'field.field.paragraph.civictheme_tip.field_c_p_flag.yml' => [],
      'field.storage.paragraph.field_c_p_marker.yml' => $string,
      'field.field.paragraph.civictheme_note.field_c_p_marker.yml' => ['label' => '[TEST] Marker'],
      'field.storage.paragraph.field_c_p_note_image.yml' => ['type' => 'image', 'cardinality' => 1, 'settings' => ['target_type' => 'file']],
      'field.field.paragraph.civictheme_note.field_c_p_note_image.yml' => ['label' => '[TEST] Image'],
      'field.storage.paragraph.field_c_p_unused.yml' => $string,
      'field.storage.user.field_c_u_name.yml' => $string,
      'field.field.user.user.field_c_u_name.yml' => ['label' => '[TEST] Name'],
    ]);
    $concepts = [
      'Note' => ['', 'note', ['NoteText' => ['node' => 'field_c_n_note', 'paragraph' => 'field_c_p_note_text']]],
      'Flag' => ['Paragraph', 'flag', ['Flag' => ['paragraph' => 'field_c_p_flag']]],
      'Marked' => ['Paragraph', 'marked', [
        'MarkedFlag' => ['paragraph' => 'field_c_p_flag'],
        'Marker' => ['paragraph' => 'field_c_p_marker'],
      ]],
    ];

    // Act.
    $message = new \CtEntityGenerator($output, $source, concepts: $concepts)->generate();

    // Assert.
    $this->assertSame("Generated 3 field interfaces and 3 bundle classes.\n", $message);
    $generated = $this->readTree($output);
    $this->assertSame([
      'src/Entity/Node/NoteFieldTrait.php',
      'src/Entity/Node/Page.php',
      'src/Entity/NoteFieldInterface.php',
      'src/Entity/Paragraph/FlagFieldInterface.php',
      'src/Entity/Paragraph/FlagFieldTrait.php',
      'src/Entity/Paragraph/MarkedFieldInterface.php',
      'src/Entity/Paragraph/MarkedFieldTrait.php',
      'src/Entity/Paragraph/Note.php',
      'src/Entity/Paragraph/NoteFieldTrait.php',
      'src/Entity/Paragraph/Tip.php',
      'tests/src/Unit/CivicthemeFieldAccessorTest.php',
    ], array_keys($generated));
    $this->assertStringContainsString(" * Defines the note fields of nodes and paragraphs.\n", $generated['src/Entity/NoteFieldInterface.php']);
    $this->assertStringContainsString("   * Gets the value.\n", $generated['src/Entity/NoteFieldInterface.php'], 'A summary too long for 1 line falls back to a short one.');
    $this->assertStringContainsString(" * Implements \\Drupal\\ct_entity\\Entity\\NoteFieldInterface by reading\n * 'field_c_n_note'.\n", $generated['src/Entity/Node/NoteFieldTrait.php']);
    $this->assertStringContainsString("use Drupal\\ct_entity\\Entity\\NoteFieldInterface;\n", $generated['src/Entity/Node/Page.php']);
    $this->assertStringContainsString("Bundle class for the 'civictheme_page' content type.", $generated['src/Entity/Node/Page.php']);
    $this->assertStringContainsString('class Note extends AbstractParagraph implements FlagFieldInterface, MarkedFieldInterface, NoteFieldInterface {', $generated['src/Entity/Paragraph/Note.php']);
    $this->assertStringContainsString('public function getNoteImage(): ?ImageItem {', $generated['src/Entity/Paragraph/Note.php'], 'A field on 1 bundle becomes a plain method.');
    $this->assertStringContainsString('class Tip extends AbstractParagraph implements FlagFieldInterface {', $generated['src/Entity/Paragraph/Tip.php'], 'A partial match covered by another concept is skipped.');
    $this->assertStringContainsString("   * Checks the 'field_c_p_flag' setting.\n", $generated['src/Entity/Paragraph/FlagFieldInterface.php'], 'A field without a label is named by its machine name.');
    $test = $generated['tests/src/Unit/CivicthemeFieldAccessorTest.php'];
    $this->assertStringContainsString('public function testImageGetter(', $test);
    $this->assertStringContainsString("yield 'ParagraphNote::Flag'", $test);
    $this->assertStringNotContainsString('ParagraphTip', $test, 'Each trait is tested once per entity type.');
    $this->assertStringNotContainsString('testDateGetter', $test, 'A test without provider rows is left out.');
    $this->assertStringNotContainsString('use Drupal\Core\Datetime\DrupalDateTime;', $test, 'An import only a left-out test uses is left out.');
    $this->assertStringNotContainsString('{{', $test);
  }

  /**
   * Tests generation stops when the configuration and the concepts disagree.
   *
   * @param array<string, mixed> $files
   *   Decoded configuration files, keyed by file name.
   * @param array<string, array{string, string, array<string, array<string, string>>}> $concepts
   *   The concept map.
   * @param string $message
   *   Text expected in the exception message.
   */
  #[DataProvider('dataProviderGenerateFailure')]
  public function testGenerateFailure(array $files, array $concepts, string $message): void {
    // Prepare.
    [$source, $output] = $this->fixture($files + ['node.type.civictheme_event.yml' => ['name' => '[TEST] Event']]);
    $generator = new \CtEntityGenerator($output, $source, concepts: $concepts);

    // Assert.
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage($message);

    // Act.
    $generator->generate();
  }

  /**
   * Data provider for testGenerateFailure.
   */
  public static function dataProviderGenerateFailure(): \Iterator {
    $string = ['type' => 'string', 'cardinality' => 1, 'settings' => []];
    $event = static fn(string $field_name, array $storage): array => [
      'field.storage.node.' . $field_name . '.yml' => $storage + ['cardinality' => 1, 'settings' => []],
      'field.field.node.civictheme_event.' . $field_name . '.yml' => ['label' => '[TEST] Field'],
    ];
    $paragraphs = [
      'paragraphs.paragraphs_type.civictheme_one.yml' => ['label' => '[TEST] One'],
      'paragraphs.paragraphs_type.civictheme_two.yml' => ['label' => '[TEST] Two'],
      'field.storage.paragraph.field_c_p_a.yml' => $string,
      'field.storage.paragraph.field_c_p_b.yml' => $string,
      'field.field.paragraph.civictheme_one.field_c_p_a.yml' => [],
      'field.field.paragraph.civictheme_two.field_c_p_b.yml' => [],
    ];

    yield 'concept field not shipped' => [[], ['X' => ['', 'x', ['X' => ['node' => 'field_c_n_missing']]]], 'Concept X names node.field_c_n_missing, which CivicTheme does not ship.'];
    yield 'concept field types differ' => [
      $event('field_c_n_x', ['type' => 'boolean']) + $paragraphs,
      ['X' => ['', 'x', ['X' => ['node' => 'field_c_n_x', 'paragraph' => 'field_c_p_a']]], 'B' => ['Paragraph', 'b', ['B' => ['paragraph' => 'field_c_p_b']]]],
      'Concept X reads X with different field types.',
    ];
    yield 'shared field without a concept' => [
      $paragraphs + ['field.field.paragraph.civictheme_two.field_c_p_a.yml' => []],
      [],
      'paragraph.field_c_p_a is on 2 bundles but in no concept. Add it to CONCEPTS.',
    ];
    yield 'concept carried in part' => [$paragraphs, ['X' => ['Paragraph', 'x', ['A' => ['paragraph' => 'field_c_p_a'], 'B' => ['paragraph' => 'field_c_p_b']]]], 'civictheme_one carries only part of concept X.'];
    yield 'concept method replacing a core method' => [$event('field_c_n_heading', ['type' => 'string']), ['X' => ['Node', 'x', ['Title' => ['node' => 'field_c_n_heading']]]], 'Node::getTitle() exists.'];
    yield 'plain method replacing a core method' => [$event('field_c_n_title', ['type' => 'string']), [], 'Node::getTitle() exists.'];
    yield 'unknown field type' => [$event('field_c_n_price', ['type' => 'decimal']), [], 'Field type decimal has no accessor kind.'];
    yield 'unknown reference target' => [$event('field_c_n_contact', ['type' => 'entity_reference', 'settings' => ['target_type' => 'user']]), [], 'Target type user has no entity interface in TARGETS.'];
    yield 'multi-value scalar' => [$event('field_c_n_counts', ['type' => 'integer', 'cardinality' => -1]), [], 'Multi-value integer fields have no accessor kind.'];
  }

  /**
   * Tests a missing test template stops generation before any file is written.
   */
  public function testGenerateWithoutTemplate(): void {
    // Prepare.
    [$source, $output] = $this->fixture(['node.type.civictheme_page.yml' => ['name' => '[TEST] Page']]);
    $generator = new \CtEntityGenerator($output, $source, $output . '/missing.tpl');

    // Act.
    try {
      $generator->generate();
      $this->fail('Generation continued without a template.');
    }
    catch (\RuntimeException $exception) {
      // Assert.
      $this->assertSame(sprintf('Cannot read the test template %s/missing.tpl.', $output), $exception->getMessage());
      $this->assertSame([], $this->readTree($output));
    }
  }

  /**
   * Tests a file that cannot be written stops generation.
   */
  public function testGenerateIntoReadOnlyDirectory(): void {
    // Prepare.
    [$source, $output] = $this->fixture(['node.type.civictheme_page.yml' => ['name' => '[TEST] Page']], 0555);
    $generator = new \CtEntityGenerator($output, $source, concepts: []);

    // Assert.
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('Cannot write %s/src/Entity/Node/Page.php.', $output));

    // Act.
    $generator->generate();
  }

  /**
   * Creates a virtual source directory of configuration and an output one.
   *
   * @param array<string, mixed> $files
   *   Decoded file contents, keyed by file name.
   * @param int $output_permissions
   *   The permissions of the output directory.
   *
   * @return array{string, string}
   *   The URLs of the source and the output directories.
   */
  protected function fixture(array $files, int $output_permissions = 0777): array {
    $root = vfsStream::setup('root', NULL, ['source' => array_map(Yaml::encode(...), $files), 'output' => []]);
    $root->getChild('output')?->chmod($output_permissions);

    return [$root->url() . '/source', $root->url() . '/output'];
  }

  /**
   * Reads every file under a directory.
   *
   * @return array<string, string>
   *   File contents, keyed by path relative to the directory and sorted.
   */
  protected function readTree(string $directory): array {
    $files = [];
    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
      $files[substr((string) $file->getPathname(), strlen($directory) + 1)] = (string) file_get_contents((string) $file->getPathname());
    }

    ksort($files);

    return $files;
  }

}
