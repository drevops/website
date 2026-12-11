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
   * Tests the files written for a bundle with unusual configuration.
   */
  public function testGenerateFromFixtures(): void {
    // Prepare.
    [$source, $output] = $this->fixture([
      // A scalar definition has no label, so the bundle name stands in.
      'node.type.civictheme_page.yml' => 'civictheme_page',
      'paragraphs.paragraphs_type.civictheme_note.yml' => ['label' => '[TEST] Note'],
      'field.storage.paragraph.field_c_p_note_text.yml' => ['type' => 'string', 'cardinality' => 1, 'settings' => []],
      'field.field.paragraph.civictheme_note.field_c_p_note_text.yml' => ['label' => '[TEST] A label far too long to fit on a single docblock line'],
      'field.storage.paragraph.field_c_p_note_flag.yml' => ['type' => 'boolean', 'cardinality' => 1, 'settings' => []],
      'field.field.paragraph.civictheme_note.field_c_p_note_flag.yml' => [],
      'field.storage.paragraph.field_c_p_unused.yml' => ['type' => 'string', 'cardinality' => 1, 'settings' => []],
      'field.storage.user.field_c_u_name.yml' => ['type' => 'string', 'cardinality' => 1, 'settings' => []],
      'field.field.user.user.field_c_u_name.yml' => ['label' => '[TEST] Name'],
    ]);

    // Act.
    $message = new \CtEntityGenerator($output, $source)->generate();

    // Assert.
    $this->assertSame("Generated 2 field interfaces and 2 bundle classes.\n", $message);
    $generated = $this->readTree($output);
    $this->assertSame([
      'src/Entity/Node/AbstractPage.php',
      'src/Entity/Node/Page.php',
      'src/Entity/Paragraph/Note.php',
      'src/Entity/Paragraph/NoteFlagFieldInterface.php',
      'src/Entity/Paragraph/NoteFlagFieldTrait.php',
      'src/Entity/Paragraph/NoteTextFieldInterface.php',
      'src/Entity/Paragraph/NoteTextFieldTrait.php',
      'tests/src/Unit/CivicthemeFieldAccessorTest.php',
    ], array_keys($generated));
    $this->assertStringEndsWith("abstract class AbstractPage extends AbstractNode {\n\n}\n", $generated['src/Entity/Node/AbstractPage.php']);
    $this->assertStringContainsString("Bundle class for the 'civictheme_page' content type.", $generated['src/Entity/Node/Page.php']);
    $this->assertStringContainsString('class Note extends AbstractParagraph implements NoteFlagFieldInterface, NoteTextFieldInterface {', $generated['src/Entity/Paragraph/Note.php']);
    $this->assertStringContainsString("   * Gets the value.\n", $generated['src/Entity/Paragraph/NoteTextFieldInterface.php']);
    $this->assertStringContainsString("   * Checks the 'NoteFlag' setting.\n", $generated['src/Entity/Paragraph/NoteFlagFieldInterface.php']);
    $test = $generated['tests/src/Unit/CivicthemeFieldAccessorTest.php'];
    $this->assertStringContainsString('public function testValueGetter(', $test);
    $this->assertStringContainsString('public function testSetter(', $test);
    $this->assertStringNotContainsString('testDateGetter', $test, 'A test without provider rows is left out.');
    $this->assertStringNotContainsString('use Drupal\Core\Datetime\DrupalDateTime;', $test, 'An import only a left-out test uses is left out.');
    $this->assertStringNotContainsString('{{', $test);
  }

  /**
   * Tests generation stops on a field the generator cannot map.
   *
   * @param array<string, mixed> $storage
   *   The field storage definition.
   * @param string $field_name
   *   The field name.
   * @param string $message
   *   Text expected in the exception message.
   */
  #[DataProvider('dataProviderGenerateFailure')]
  public function testGenerateFailure(array $storage, string $field_name, string $message): void {
    // Prepare.
    [$source, $output] = $this->fixture([
      'node.type.civictheme_event.yml' => ['name' => '[TEST] Event'],
      'field.storage.node.' . $field_name . '.yml' => $storage + ['cardinality' => 1, 'settings' => []],
      'field.field.node.civictheme_event.' . $field_name . '.yml' => ['label' => '[TEST] Field'],
    ]);
    $generator = new \CtEntityGenerator($output, $source);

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
    yield 'getter replacing a core method' => [['type' => 'string'], 'field_c_n_title', 'Node::getTitle() exists. Add Node\Title to METHOD_NAMES.'];
    yield 'unknown field type' => [['type' => 'decimal'], 'field_c_n_price', 'Field type decimal has no accessor kind.'];
    yield 'unknown reference target' => [['type' => 'entity_reference', 'settings' => ['target_type' => 'user']], 'field_c_n_contact', 'Target type user has no entity interface in TARGETS.'];
    yield 'multi-value scalar' => [['type' => 'integer', 'cardinality' => -1], 'field_c_n_counts', 'Multi-value integer fields have no accessor kind.'];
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
    $generator = new \CtEntityGenerator($output, $source);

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
