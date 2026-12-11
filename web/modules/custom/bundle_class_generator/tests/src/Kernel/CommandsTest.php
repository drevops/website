<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Kernel;

use Drupal\bundle_class_generator\Drush\Commands\BundleClassGeneratorCommands;
use Drupal\bundle_class_generator\Manifest\Manifest;
use Drupal\bundle_class_generator\PlanRunner;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Tests the Drush commands with the module's real services.
 */
#[CoversClass(BundleClassGeneratorCommands::class)]
#[CoversClass(PlanRunner::class)]
#[Group('bundle_class_generator')]
#[RunTestsInSeparateProcesses]
class CommandsTest extends BundleClassGeneratorKernelTestBase {

  /**
   * The fixture config directory, relative to the Drupal root.
   */
  protected const string FIXTURE_DIR = 'modules/custom/bundle_class_generator/tests/fixtures/config';

  /**
   * The output the command under test wrote.
   */
  protected BufferedOutput $buffer;

  /**
   * A scratch directory for plans and generated files.
   */
  protected string $scratch;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->scratch = $this->siteDirectory . '/bcg';
    mkdir($this->scratch, 0777, TRUE);
  }

  /**
   * Tests the field list from the site and from a config directory.
   *
   * @param array<string, mixed> $options
   *   The command options.
   * @param list<string> $expected
   *   The expected 'bundle.field' rows.
   */
  #[DataProvider('dataProviderFields')]
  public function testFields(array $options, array $expected): void {
    $rows = $this->command()->fields($options + ['source' => 'site', 'dir' => NULL, 'entity-type' => 'node', 'bundle' => NULL, 'exclude' => NULL, 'groups' => FALSE, 'format' => 'table'])->getArrayCopy();

    $this->assertSame($expected, array_map(static fn(array $row): string => $row['bundle'] . '.' . $row['field'], $rows));
  }

  /**
   * Data provider for testFields.
   */
  public static function dataProviderFields(): \Iterator {
    yield 'site' => [[], ['bcg_event.field_bcg_organiser', 'bcg_event.field_bcg_subtitle', 'bcg_story.field_bcg_featured', 'bcg_story.field_bcg_subtitle']];
    yield 'config directory' => [['source' => 'dir', 'dir' => self::FIXTURE_DIR], ['bcg_event.field_bcg_organiser', 'bcg_event.field_bcg_subtitle', 'bcg_story.field_bcg_featured', 'bcg_story.field_bcg_subtitle']];
    yield 'bundle and exclusion' => [['bundle' => 'bcg_story', 'exclude' => 'field_bcg_feat*'], ['bcg_story.field_bcg_subtitle']];
    yield 'groups of a bundle' => [['bundle' => 'bcg_event', 'groups' => TRUE], ['bcg_event.field_bcg_organiser', 'bcg_event.field_bcg_subtitle', '(group).field_bcg_subtitle', '(group).field_bcg_organiser']];
    yield 'groups without excluded fields' => [['exclude' => 'field_bcg_subtitle', 'groups' => TRUE], ['bcg_event.field_bcg_organiser', 'bcg_story.field_bcg_featured', '(group).field_bcg_featured', '(group).field_bcg_organiser']];
  }

  /**
   * Tests exporting a manifest, refusing to replace it, and forcing it.
   */
  public function testExport(): void {
    $command = $this->command();
    $manifest = $this->moduleDirectory() . '/' . Manifest::FILENAME;
    $original = (string) file_get_contents($manifest);
    $options = ['source-dir' => NULL, 'entity-types' => NULL, 'exclude' => NULL, 'manual' => NULL, 'force' => FALSE];

    $this->assertSame(1, $command->export('bcg_test_generated', $options));
    $this->assertStringContainsString('[error] Module bcg_test_generated already has a bundle_class_generator.manifest.yml.', $this->buffer->fetch());

    try {
      $this->assertSame(0, $command->export('bcg_test_generated', ['force' => TRUE] + $options));
      $this->assertStringContainsString('bcg_test_generated/bundle_class_generator.manifest.yml.', $this->buffer->fetch());
      $this->assertStringContainsString('source_dir: ' . self::FIXTURE_DIR, (string) file_get_contents($manifest), 'Settings not given as options are kept from the manifest.');
      $this->assertStringContainsString('Subtitle:', (string) file_get_contents($manifest));

      unlink($manifest);
      $this->container->get('bundle_class_generator.manifest_repository')->reset();
      $this->assertSame(0, $command->export('bcg_test_generated', ['source-dir' => self::FIXTURE_DIR, 'entity-types' => 'node', 'exclude' => 'field_bcg_x', 'manual' => ''] + $options));
      $this->assertStringContainsString('Created bcg_test_generated/bundle_class_generator.manifest.yml.', $this->buffer->fetch());
      $this->assertStringContainsString('- field_bcg_x', (string) file_get_contents($manifest));
    }
    finally {
      file_put_contents($manifest, $original);
    }

    $this->assertSame(1, $command->export('bcg_test_missing', $options));
    $this->assertStringContainsString('[error] Module bcg_test_missing does not exist.', $this->buffer->fetch());
  }

  /**
   * Tests validating the manifests.
   *
   * @param string $search
   *   Text to replace in the manifest.
   * @param string $replace
   *   The replacement.
   * @param string $format
   *   The output format.
   * @param int $expected_code
   *   The expected exit code.
   * @param string $expected_output
   *   Text the output contains.
   */
  #[DataProvider('dataProviderValidate')]
  public function testValidate(string $search, string $replace, string $format, int $expected_code, string $expected_output): void {
    $manifest = $this->moduleDirectory() . '/' . Manifest::FILENAME;
    $original = (string) file_get_contents($manifest);
    file_put_contents($manifest, str_replace($search, $replace, $original));

    try {
      $this->assertSame($expected_code, $this->command()->validate('bcg_test_generated', ['format' => $format]));
      $this->assertStringContainsString($expected_output, $this->buffer->fetch());
    }
    finally {
      file_put_contents($manifest, $original);
    }
  }

  /**
   * Data provider for testValidate.
   */
  public static function dataProviderValidate(): \Iterator {
    yield 'valid' => ['', '', 'table', 0, 'The plan is valid.'];
    yield 'valid as json' => ['', '', 'json', 0, '"valid": true'];
    yield 'invalid' => ['node: field_bcg_subtitle', 'node: field_bcg_missing', 'table', 1, '[error] Concept Subtitle names node.field_bcg_missing'];
    yield 'invalid as json' => ['node: field_bcg_subtitle', 'node: field_bcg_missing', 'json', 1, '"valid": false'];
    yield 'unknown scheme' => ['scheme: concept_trait', 'scheme: other', 'table', 1, 'The plan names scheme "other".'];
    yield 'unreadable source' => [self::FIXTURE_DIR, 'modules/missing', 'table', 1, 'Cannot read the config directory'];
    yield 'record edited by hand' => ['checksum: ', "checksum: 0\nx: ", 'table', 1, 'does not match its checksum'];
  }

  /**
   * Tests generating into a destination and into the module.
   */
  public function testGenerate(): void {
    $command = $this->command();
    $options = ['modified' => 'keep', 'missing' => 'restore', 'obsolete' => 'delete', 'dry-run' => FALSE, 'diff' => FALSE, 'check' => FALSE, 'destination' => $this->scratch . '/out', 'templates' => NULL, 'no-tests' => FALSE];

    $this->assertSame(0, $command->generate('bcg_test_generated', ['dry-run' => TRUE, 'diff' => TRUE] + $options));
    $this->assertStringContainsString('+++ b/bcg_test_generated/src/Entity/Node/Story.php', $this->buffer->fetch());
    $this->assertDirectoryDoesNotExist($this->scratch . '/out');

    $this->assertSame(0, $command->generate('bcg_test_generated', $options));
    $this->assertStringContainsString('Changed 10 of 10 files.', $this->buffer->fetch());
    $this->assertFileExists($this->scratch . '/out/bcg_test_generated/tests/src/Unit/BcgTestGeneratedFieldAccessorTest.php');

    $this->assertSame(1, $command->generate('other', $options));
    $this->assertStringContainsString('[error] Module other has no bundle_class_generator.manifest.yml.', $this->buffer->fetch());

    $this->assertSame(1, $command->generate('bcg_test_generated', ['templates' => $this->scratch . '/missing'] + $options));
    $this->assertStringContainsString('[error] The template directory', $this->buffer->fetch());

    $this->assertSame(1, $command->generate('bcg_test_generated', ['modified' => 'merge'] + $options));
    $this->assertStringContainsString('[error] --modified is "merge". Use keep, overwrite, fail.', $this->buffer->fetch());
  }

  /**
   * Tests each policy on a module whose generated code was edited by hand.
   */
  public function testGeneratePolicies(): void {
    $command = $this->command();
    $story = $this->moduleDirectory() . '/src/Entity/Node/Story.php';
    $event = $this->moduleDirectory() . '/src/Entity/Node/Event.php';
    $manifest = $this->moduleDirectory() . '/' . Manifest::FILENAME;
    $originals = array_map(file_get_contents(...), ['story' => $story, 'event' => $event, 'manifest' => $manifest]);
    $options = ['modified' => 'keep', 'missing' => 'restore', 'obsolete' => 'delete', 'dry-run' => FALSE, 'diff' => FALSE, 'check' => FALSE, 'destination' => NULL, 'templates' => NULL, 'no-tests' => TRUE];
    $edited = str_replace("return \$this->getFieldBoolean('field_bcg_featured');", "return (bool) \$this->getFieldBoolean('field_bcg_featured');", (string) $originals['story']);
    $edited = str_replace("\n}\n", "\n  /**\n   * Gets the label.\n   */\n  public function label(): string {\n    return '[TEST] Story';\n  }\n\n}\n", $edited);

    try {
      file_put_contents($story, $edited);
      unlink($event);

      $this->assertSame(1, $command->generate('bcg_test_generated', ['modified' => 'fail'] + $options));
      $output = $this->buffer->fetch();
      $this->assertStringContainsString('[error] bcg_test_generated/src/Entity/Node/Story.php: method getFeatured is modified.', $output);
      $this->assertSame($edited, file_get_contents($story), 'Nothing is written when the policy fails.');

      $this->assertSame(0, $command->generate('bcg_test_generated', ['missing' => 'keep-deleted'] + $options));
      $output = $this->buffer->fetch();
      $this->assertStringContainsString("kept bcg_test_generated/src/Entity/Node/Story.php\n  modified method getFeatured\n  custom method label", $output);
      $this->assertFileDoesNotExist($event);
      $this->assertSame($edited, file_get_contents($story));

      $rows = $command->status('bcg_test_generated', ['all' => TRUE, 'format' => 'table'])->getArrayCopy();
      $states = array_map(static fn(array $row): string => $row['path'] . ':' . $row['state'] . ':' . $row['member'] . ':' . $row['member_state'], $rows);
      $this->assertContains('src/Entity/Node/Story.php:modified:method getFeatured:modified', $states);
      $this->assertContains('src/Entity/Node/Story.php:modified:method label:custom', $states);
      $this->assertContains('src/Entity/Node/Event.php:missing::', $states);
      $this->assertContains('src/Entity/Node/AbstractNode.php:scaffold::', $states);

      $this->assertSame(0, $command->generate('bcg_test_generated', ['modified' => 'overwrite'] + $options));
      $this->assertStringContainsString('created bcg_test_generated/src/Entity/Node/Event.php', $this->buffer->fetch());
      $this->assertStringContainsString('public function label(): string', (string) file_get_contents($story), 'Overwriting keeps custom members.');
      $this->assertStringNotContainsString('(bool)', (string) file_get_contents($story));
    }
    finally {
      file_put_contents($story, $originals['story']);
      file_put_contents($event, $originals['event']);
      file_put_contents($manifest, $originals['manifest']);
    }
  }

  /**
   * Tests the status command reports a broken manifest as an exception.
   */
  public function testStatusError(): void {
    $manifest = $this->moduleDirectory() . '/' . Manifest::FILENAME;
    $original = (string) file_get_contents($manifest);
    file_put_contents($manifest, "format: 2\n");

    try {
      $this->expectException(\RuntimeException::class);
      $this->expectExceptionMessage('bcg_test_generated/bundle_class_generator.manifest.yml has format 2.');
      $this->command()->status('bcg_test_generated', ['all' => FALSE, 'format' => 'table']);
    }
    finally {
      file_put_contents($manifest, $original);
    }
  }

  /**
   * Tests the check passes on the fixture module and fails on drift.
   */
  public function testGenerateCheck(): void {
    $command = $this->command();
    $options = ['modified' => 'keep', 'missing' => 'restore', 'obsolete' => 'delete', 'dry-run' => FALSE, 'diff' => TRUE, 'check' => TRUE, 'destination' => NULL, 'templates' => NULL, 'no-tests' => TRUE];

    $this->assertSame(0, $command->generate('bcg_test_generated', $options));
    $this->assertStringContainsString('All 10 files are current.', $this->buffer->fetch());

    // A template override changes every rendered bundle class.
    mkdir($this->scratch . '/templates');
    file_put_contents($this->scratch . '/templates/bundle-class.php.twig', "<?php\n\n// [TEST] Drift.\n");

    $this->assertSame(BundleClassGeneratorCommands::EXIT_OUTDATED, $command->generate('bcg_test_generated', ['templates' => $this->scratch . '/templates'] + $options));
    $output = $this->buffer->fetch();
    $this->assertStringContainsString('3 of 10 files are out of date.', $output);
    $this->assertStringContainsString('+// [TEST] Drift.', $output);
  }

  /**
   * Tests write failures and the warning about an edited record.
   */
  public function testWriteFailures(): void {
    $command = $this->command();
    $manifest = $this->moduleDirectory() . '/' . Manifest::FILENAME;
    $original = (string) file_get_contents($manifest);
    $options = ['modified' => 'keep', 'missing' => 'restore', 'obsolete' => 'delete', 'dry-run' => TRUE, 'diff' => FALSE, 'check' => FALSE, 'destination' => NULL, 'templates' => NULL, 'no-tests' => TRUE];

    try {
      file_put_contents($manifest, str_replace('checksum: ', "checksum: 0\nunused: ", $original));
      $this->assertSame(0, $command->generate('bcg_test_generated', $options));
      $this->assertStringContainsString('[warning] The record in bcg_test_generated/bundle_class_generator.manifest.yml does not match its checksum', $this->buffer->fetch());

      // A directory in place of the manifest cannot be written as a file.
      unlink($manifest);
      mkdir($manifest);
      $this->container->get('bundle_class_generator.manifest_repository')->reset();
      $this->assertSame(1, $command->export('bcg_test_generated', ['source-dir' => self::FIXTURE_DIR, 'entity-types' => NULL, 'exclude' => NULL, 'manual' => NULL, 'force' => FALSE]));
      $this->assertStringContainsString('[error] ', $this->buffer->fetch());
    }
    finally {
      if (is_dir($manifest)) {
        rmdir($manifest);
      }

      file_put_contents($manifest, $original);
    }

    // A file in place of the destination cannot hold module directories.
    file_put_contents($this->scratch . '/blocked', '');
    $this->container->get('bundle_class_generator.manifest_repository')->reset();
    $this->assertSame(1, $command->generate('bcg_test_generated', ['dry-run' => FALSE, 'destination' => $this->scratch . '/blocked'] + $options));
    $this->assertStringContainsString('[error] ', $this->buffer->fetch());
  }

  /**
   * Tests listing the schemes.
   */
  public function testSchemes(): void {
    $this->assertSame(0, $this->command()->schemes());
    $this->assertStringStartsWith('concept_trait  An abstract class per entity type', $this->buffer->fetch());
  }

  /**
   * Tests the coverage report and its check.
   */
  public function testCoverage(): void {
    $command = $this->command();
    $options = ['source' => 'site', 'dir' => NULL, 'module' => NULL, 'entity-type' => 'node', 'bundle' => NULL, 'exclude' => NULL, 'show' => 'all', 'check' => TRUE, 'site-modules' => 'bcg_test_generated', 'format' => 'table'];

    $this->assertSame(0, $command->coverage($options));
    $this->assertStringContainsString('4 covered, 0 uncovered, 0 excluded, 0 stale.', $this->buffer->fetch());

    $this->assertSame(0, $command->coverage(['source' => 'dir', 'dir' => self::FIXTURE_DIR, 'format' => 'markdown'] + $options), 'The literal field names in generated bodies are found.');
    $this->assertStringContainsString('## Coverage per bundle', $this->buffer->fetch());

    FieldStorageConfig::create(['field_name' => 'field_bcg_extra', 'entity_type' => 'node', 'type' => 'string'])->save();
    FieldConfig::create(['field_name' => 'field_bcg_extra', 'entity_type' => 'node', 'bundle' => 'bcg_story', 'label' => '[TEST] Extra'])->save();

    $this->assertSame(1, $command->coverage(['format' => 'json'] + $options));
    $this->assertStringContainsString('node.bcg_story: field_bcg_extra has no accessor.', $this->buffer->fetch());
    $this->assertSame(0, $command->coverage(['check' => FALSE] + $options), 'Without the check, a gap is only reported.');
  }

  /**
   * Tests drawing the diagram to the output and to a file.
   */
  public function testDiagram(): void {
    $command = $this->command();
    $options = ['format' => 'mermaid', 'entity-type' => 'node', 'bundle' => 'bcg_story', 'module' => NULL, 'methods' => TRUE, 'output' => NULL];

    $this->assertSame(0, $command->diagram($options));
    $this->assertStringContainsString('class Drupal_bcg_test_generated_Entity_Node_Story["Story"]', $this->buffer->fetch());

    $file = $this->scratch . '/diagram.txt';
    $this->assertSame(0, $command->diagram(['format' => 'ascii', 'output' => $file] + $options));
    $this->assertStringContainsString('Drupal\bcg_test_generated\Entity\Node\Story (node.bcg_story)', (string) file_get_contents($file));
    $this->buffer->fetch();

    // A file cannot be written below a path that is itself a file.
    $this->assertSame(1, $command->diagram(['output' => $file . '/diagram.txt'] + $options));
    $this->assertStringContainsString('[error] ', $this->buffer->fetch());
  }

  /**
   * Tests the migration report and its failure on a module without classes.
   */
  public function testMigrationReport(): void {
    $command = $this->command();

    $this->assertSame(0, $command->migrationReport('bcg_test_generated', ['entity-type' => 'node', 'bundle' => NULL, 'format' => 'table']));
    $this->assertStringContainsString('No bundle is claimed by a class other than the generated one.', $this->buffer->fetch());

    $this->assertSame(1, $command->migrationReport('bundle_class_generator', ['entity-type' => NULL, 'bundle' => NULL, 'format' => 'json']));
    $this->assertStringContainsString('[error] Module bundle_class_generator has no bundle_class_generator.manifest.yml.', $this->buffer->fetch());
  }

  /**
   * Creates the command with a fresh output buffer.
   */
  protected function command(): BundleClassGeneratorCommands {
    $command = BundleClassGeneratorCommands::create($this->container);
    $this->buffer = new BufferedOutput();
    $command->setInput(new ArrayInput([]));
    $command->setOutput($this->buffer);

    return $command;
  }

  /**
   * Gets the directory of the fixture module.
   */
  protected function moduleDirectory(): string {
    return $this->root . '/' . $this->container->get('extension.list.module')->getPath('bcg_test_generated');
  }

}
