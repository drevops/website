<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Kernel;

use Drupal\bundle_class_generator\Drush\Commands\BundleClassGeneratorCommands;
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
   * Tests exporting a plan to the output and to a file.
   */
  public function testPlanExport(): void {
    $command = $this->command();

    $this->assertSame(0, $command->planExport('bcg_test_generated', ['output' => NULL]));
    $this->assertStringContainsString("module: bcg_test_generated\n", $this->buffer->fetch());

    $file = $this->scratch . '/missing/directory/exported.plan.yml';
    $this->assertSame(0, $command->planExport('bcg_test_generated', ['output' => $file]), 'A missing directory is created.');
    $this->assertStringContainsString('Subtitle:', (string) file_get_contents($file));
    $this->assertStringContainsString('Wrote ', $this->buffer->fetch());

    $this->assertSame(1, $command->planExport('bcg_test_missing', ['output' => NULL]));
    $this->assertStringContainsString('[error] Module bcg_test_missing does not exist.', $this->buffer->fetch());
  }

  /**
   * Tests validating plans.
   *
   * @param string $yaml
   *   The plan.
   * @param string $format
   *   The output format.
   * @param int $expected_code
   *   The expected exit code.
   * @param string $expected_output
   *   Text the output contains.
   */
  #[DataProvider('dataProviderValidate')]
  public function testValidate(string $yaml, string $format, int $expected_code, string $expected_output): void {
    $file = $this->scratch . '/plan.yml';
    file_put_contents($file, $yaml);

    $this->assertSame($expected_code, $this->command()->validate($file, ['format' => $format]));
    $this->assertStringContainsString($expected_output, $this->buffer->fetch());
  }

  /**
   * Data provider for testValidate.
   */
  public static function dataProviderValidate(): \Iterator {
    $valid = self::plan();
    $invalid = str_replace('Subtitle: { node: field_bcg_subtitle }', 'Subtitle: { node: field_bcg_missing }', $valid);

    yield 'valid' => [$valid, 'table', 0, 'The plan is valid.'];
    yield 'valid as json' => [$valid, 'json', 0, '"valid": true'];
    yield 'invalid' => [$invalid, 'table', 1, '[error] Concept Subtitle names node.field_bcg_missing'];
    yield 'invalid as json' => [$invalid, 'json', 1, '"valid": false'];
    yield 'unknown scheme' => [str_replace('concept_trait', 'other', $valid), 'table', 1, 'The plan names scheme "other".'];
    yield 'unreadable source' => [str_replace(self::FIXTURE_DIR, 'modules/missing', $valid), 'table', 1, 'Cannot read the config directory'];
  }

  /**
   * Tests generating into a destination, then checking it is current.
   */
  public function testGenerate(): void {
    $plan = $this->scratch . '/plan.yml';
    file_put_contents($plan, self::plan());
    $command = $this->command();
    $options = ['layer' => NULL, 'dry-run' => FALSE, 'diff' => FALSE, 'check' => FALSE, 'prune' => FALSE, 'destination' => $this->scratch . '/out', 'templates' => NULL, 'no-tests' => FALSE];

    $this->assertSame(0, $command->generate($plan, ['dry-run' => TRUE, 'diff' => TRUE] + $options));
    $this->assertStringContainsString('+++ b/bcg_test_generated/src/Entity/Node/Story.php', $this->buffer->fetch());
    $this->assertDirectoryDoesNotExist($this->scratch . '/out');

    $this->assertSame(0, $command->generate($plan, ['layer' => 'bcg_test_generated'] + $options));
    $this->assertStringContainsString('Changed 10 of 10 files.', $this->buffer->fetch());
    $this->assertFileExists($this->scratch . '/out/bcg_test_generated/tests/src/Unit/BcgTestGeneratedFieldAccessorTest.php');

    $this->assertSame(0, $command->generate($plan, ['no-tests' => TRUE, 'prune' => TRUE] + $options));
    $this->assertStringNotContainsString('deleted', $this->buffer->fetch(), 'Skipping tests keeps the generated test the plan still produces.');
    $this->assertFileExists($this->scratch . '/out/bcg_test_generated/tests/src/Unit/BcgTestGeneratedFieldAccessorTest.php');

    unlink($this->scratch . '/out/bcg_test_generated/src/Entity/Node/Story.php');
    file_put_contents($this->scratch . '/out/bcg_test_generated/src/Entity/Node/Orphan.php', "<?php\n\n/**\n * @generated bundle_class_generator\n */\n");
    $this->assertSame(0, $command->generate($plan, ['prune' => TRUE] + $options));
    $output = $this->buffer->fetch();
    $this->assertStringContainsString('created bcg_test_generated/src/Entity/Node/Story.php', $output);
    $this->assertStringContainsString('deleted bcg_test_generated/src/Entity/Node/Orphan.php', $output);

    $this->assertSame(1, $command->generate($plan, ['layer' => 'other'] + $options));
    $this->assertStringContainsString('[error] The plan has no layer for module other.', $this->buffer->fetch());

    $this->assertSame(1, $command->generate($plan, ['templates' => $this->scratch . '/missing'] + $options));
    $this->assertStringContainsString('[error] The template directory', $this->buffer->fetch());
  }

  /**
   * Tests the check passes on the fixture module and fails on drift.
   */
  public function testGenerateCheck(): void {
    $command = $this->command();
    $options = ['layer' => NULL, 'dry-run' => FALSE, 'diff' => TRUE, 'check' => TRUE, 'prune' => FALSE, 'destination' => NULL, 'templates' => NULL, 'no-tests' => TRUE];

    $this->assertSame(0, $command->generate('bcg_test_generated', $options));
    $this->assertStringContainsString('All 9 generated files are current.', $this->buffer->fetch());

    // A template override changes every rendered bundle class.
    mkdir($this->scratch . '/templates');
    file_put_contents($this->scratch . '/templates/bundle-class.php.twig', "<?php\n\n// [TEST] Drift.\n");

    $this->assertSame(BundleClassGeneratorCommands::EXIT_OUTDATED, $command->generate('bcg_test_generated', ['templates' => $this->scratch . '/templates'] + $options));
    $output = $this->buffer->fetch();
    $this->assertStringContainsString('2 of 9 generated files are out of date.', $output);
    $this->assertStringContainsString('+// [TEST] Drift.', $output);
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
    $options = ['source' => 'site', 'dir' => NULL, 'module' => NULL, 'entity-type' => 'node', 'bundle' => NULL, 'exclude' => NULL, 'detect' => 'auto', 'show' => 'all', 'check' => TRUE, 'site-modules' => 'bcg_test_generated', 'format' => 'table'];

    $this->assertSame(0, $command->coverage($options));
    $this->assertStringContainsString('4 covered, 0 uncovered, 0 excluded, 0 stale.', $this->buffer->fetch());

    $this->assertSame(0, $command->coverage(['source' => 'dir', 'dir' => self::FIXTURE_DIR, 'detect' => 'parse', 'format' => 'markdown'] + $options), 'Parsing finds the literal field names in generated bodies.');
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
    $this->assertStringContainsString('[error] Module bundle_class_generator contains no generated bundle classes.', $this->buffer->fetch());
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
   * Gets the plan the fixture module is generated from.
   */
  protected static function plan(): string {
    return implode("\n", [
      'scheme: concept_trait',
      'layers:',
      '  - module: bcg_test_generated',
      '    source: dir',
      '    source_dir: ' . self::FIXTURE_DIR,
      '    registration: fill_in',
      '    entity_types:',
      '      node: { prefixes: [field_bcg_] }',
      '    bundle_prefixes: [bcg_]',
      '    concepts:',
      '      Subtitle:',
      '        scope: node',
      '        methods:',
      '          Subtitle: { node: field_bcg_subtitle }',
      '',
    ]);
  }

}
