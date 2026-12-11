<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Generator;

use Drupal\bundle_class_generator\Generator\FileResult;
use Drupal\bundle_class_generator\Generator\Generator;
use Drupal\bundle_class_generator\Scheme\GeneratedFile;
use Drupal\bundle_class_generator\Scheme\HierarchySchemeInterface;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests rendering files and comparing them with the files on disk.
 */
#[CoversClass(Generator::class)]
#[CoversClass(GeneratedFile::class)]
#[Group('bundle_class_generator')]
class GeneratorTest extends UnitTestCase {

  /**
   * A generated file's content.
   */
  protected const string GENERATED = "<?php\n\n/**\n * Old.\n *\n * @generated bundle_class_generator\n */\n";

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    vfsStream::setup('root', NULL, [
      'templates' => [
        'stub' => ['file.twig' => '{{ value }}'],
        'root.twig' => 'root {{ value }}',
      ],
      'override' => ['file.twig' => 'override {{ value }}'],
      'ct' => [
        'src' => [
          'Same.php' => 'same',
          'Different.php' => 'old',
          'Scaffold.php' => 'hand-edited',
          'Stale.php' => self::GENERATED,
          'Hand.php' => "<?php\n\n/**\n * Hand-written.\n */\n",
          'Notes.txt' => self::GENERATED,
          'Nested' => ['Stale.php' => self::GENERATED],
        ],
        'tests' => ['src' => ['StaleTest.php' => self::GENERATED]],
      ],
      'site' => [],
    ]);
  }

  /**
   * Tests the status of each compared file.
   *
   * @param \Drupal\bundle_class_generator\Scheme\GeneratedFile $file
   *   The file.
   * @param string $status
   *   The expected status.
   * @param string $old
   *   The expected old content.
   * @param string $new
   *   The expected new content.
   */
  #[DataProvider('dataProviderCompare')]
  public function testCompare(GeneratedFile $file, string $status, string $old, string $new): void {
    // Prepare.
    $generator = new Generator(vfsStream::url('root/templates'));

    // Act.
    $results = $generator->compare(self::scheme(), [$file], self::destinations());

    // Assert.
    $this->assertCount(1, $results);
    $this->assertSame($file->module, $results[0]->module);
    $this->assertSame($file->path, $results[0]->path);
    $this->assertSame(vfsStream::url('root/' . $file->module . '/' . $file->path), $results[0]->absolutePath);
    $this->assertSame($status, $results[0]->status);
    $this->assertSame($old, $results[0]->old);
    $this->assertSame($new, $results[0]->new);
  }

  /**
   * Data provider for testCompare.
   */
  public static function dataProviderCompare(): \Iterator {
    yield 'created' => [new GeneratedFile('ct', 'src/New.php', 'file.twig', ['value' => 'new']), FileResult::CREATED, '', 'new'];
    yield 'unchanged' => [new GeneratedFile('ct', 'src/Same.php', 'file.twig', ['value' => 'same']), FileResult::UNCHANGED, 'same', 'same'];
    yield 'updated' => [new GeneratedFile('ct', 'src/Different.php', 'file.twig', ['value' => 'new']), FileResult::UPDATED, 'old', 'new'];
    yield 'scaffold present is preserved' => [new GeneratedFile('ct', 'src/Scaffold.php', 'file.twig', ['value' => 'new'], TRUE), FileResult::PRESERVED, 'hand-edited', 'hand-edited'];
    yield 'scaffold missing is created' => [new GeneratedFile('site', 'src/Scaffold.php', 'file.twig', ['value' => 'new'], TRUE), FileResult::CREATED, '', 'new'];
    yield 'template from the root directory' => [new GeneratedFile('site', 'src/Root.php', 'root.twig', ['value' => 'value']), FileResult::CREATED, '', 'root value'];
  }

  /**
   * Tests pruning reports only generated PHP files the plan no longer makes.
   */
  public function testComparePrune(): void {
    // Prepare.
    $generator = new Generator(vfsStream::url('root/templates'));
    $files = [new GeneratedFile('ct', 'src/Stale.php', 'file.twig', ['value' => self::GENERATED])];

    // Act.
    $results = $generator->compare(self::scheme(), $files, self::destinations(), NULL, TRUE);

    // Assert.
    $statuses = array_map(static fn(FileResult $result): string => $result->module . ':' . $result->path . ':' . $result->status, $results);
    $this->assertSame([
      'ct:src/Stale.php:unchanged',
      'ct:src/Nested/Stale.php:deleted',
      'ct:tests/src/StaleTest.php:deleted',
    ], $statuses);
    $this->assertSame(self::GENERATED, $results[1]->old);
    $this->assertSame('', $results[1]->new);
    $this->assertSame(vfsStream::url('root/ct/src/Nested/Stale.php'), $results[1]->absolutePath);
  }

  /**
   * Tests a file without a destination is refused.
   */
  public function testCompareMissingDestination(): void {
    // Prepare.
    $generator = new Generator(vfsStream::url('root/templates'));

    // Assert.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('No destination was given for module other.');

    // Act.
    $generator->compare(self::scheme(), [new GeneratedFile('other', 'src/New.php', 'file.twig', ['value' => 'new'])], self::destinations());
  }

  /**
   * Tests a template in the override directory wins.
   */
  public function testCompareTemplateOverride(): void {
    // Prepare.
    $generator = new Generator(vfsStream::url('root/templates'));
    $files = [
      new GeneratedFile('ct', 'src/New.php', 'file.twig', ['value' => 'new']),
      new GeneratedFile('ct', 'src/Root.php', 'root.twig', ['value' => 'kept']),
    ];

    // Act.
    $results = $generator->compare(self::scheme(), $files, self::destinations(), vfsStream::url('root/override'));

    // Assert.
    $this->assertSame('override new', $results[0]->new);
    $this->assertSame('root kept', $results[1]->new);
  }

  /**
   * Tests a missing override directory is refused.
   */
  public function testCompareMissingTemplateOverride(): void {
    // Prepare.
    $generator = new Generator(vfsStream::url('root/templates'));

    // Assert.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The template directory vfs://root/missing does not exist.');

    // Act.
    $generator->compare(self::scheme(), [], self::destinations(), vfsStream::url('root/missing'));
  }

  /**
   * Tests applying results writes, removes and keeps files.
   */
  public function testApply(): void {
    // Prepare.
    $generator = new Generator(vfsStream::url('root/templates'));
    $results = [
      self::fileResult('ct', 'src/Created/New.php', FileResult::CREATED, 'created'),
      self::fileResult('ct', 'src/Different.php', FileResult::UPDATED, 'updated'),
      self::fileResult('ct', 'src/Stale.php', FileResult::DELETED, ''),
      self::fileResult('ct', 'src/Same.php', FileResult::UNCHANGED, 'ignored'),
      self::fileResult('ct', 'src/Scaffold.php', FileResult::PRESERVED, 'ignored'),
    ];

    // Act.
    $generator->apply($results);

    // Assert.
    $this->assertSame('created', file_get_contents(vfsStream::url('root/ct/src/Created/New.php')));
    $this->assertSame('updated', file_get_contents(vfsStream::url('root/ct/src/Different.php')));
    $this->assertFileDoesNotExist(vfsStream::url('root/ct/src/Stale.php'));
    $this->assertSame('same', file_get_contents(vfsStream::url('root/ct/src/Same.php')));
    $this->assertSame('hand-edited', file_get_contents(vfsStream::url('root/ct/src/Scaffold.php')));
  }

  /**
   * Tests the unified diff of a result.
   */
  public function testDiff(): void {
    // Prepare.
    $generator = new Generator(vfsStream::url('root/templates'));
    $result = new FileResult('ct', 'src/Page.php', '/app/ct/src/Page.php', FileResult::UPDATED, "a\nb\n", "a\nc\n");

    // Act.
    $diff = $generator->diff($result);

    // Assert.
    $this->assertSame("--- a/ct/src/Page.php\n+++ b/ct/src/Page.php\n@@ @@\n a\n-b\n+c\n", $diff);
  }

  /**
   * Tests detecting the generated marker.
   */
  #[DataProvider('dataProviderIsGenerated')]
  public function testIsGenerated(string $content, bool $expected): void {
    // Act.
    $actual = Generator::isGenerated($content);

    // Assert.
    $this->assertSame($expected, $actual);
  }

  /**
   * Data provider for testIsGenerated.
   */
  public static function dataProviderIsGenerated(): \Iterator {
    yield 'docblock marker' => [self::GENERATED, TRUE];
    yield 'no marker' => ["<?php\n\n/**\n * Hand-written.\n */\n", FALSE];
    yield 'marker outside a docblock line' => ["<?php\n// @generated bundle_class_generator\n", FALSE];
    yield 'marker without a line end' => [' * @generated bundle_class_generator', FALSE];
  }

  /**
   * Gets a scheme whose templates live in the 'stub' directory.
   */
  protected static function scheme(): HierarchySchemeInterface {
    return new class() implements HierarchySchemeInterface {

      /**
       * {@inheritdoc}
       */
      public function id(): string {
        return 'stub';
      }

      /**
       * {@inheritdoc}
       */
      public function description(): string {
        return '[TEST] Stub scheme.';
      }

      /**
       * {@inheritdoc}
       */
      public function templateDirectory(): string {
        return 'stub';
      }

      /**
       * {@inheritdoc}
       */
      public function files(array $layers): array {
        return [];
      }

    };
  }

  /**
   * Gets the module directories.
   *
   * @return array<string, string>
   *   The directories, keyed by module.
   */
  protected static function destinations(): array {
    return ['ct' => vfsStream::url('root/ct'), 'site' => vfsStream::url('root/site')];
  }

  /**
   * Builds a result for a file under the virtual root.
   */
  protected static function fileResult(string $module, string $path, string $status, string $new): FileResult {
    return new FileResult($module, $path, vfsStream::url('root/' . $module . '/' . $path), $status, '', $new);
  }

}
