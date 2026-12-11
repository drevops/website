<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Merge;

use Drupal\bundle_class_generator\Merge\Members;
use Drupal\bundle_class_generator\Merge\MemberSplitter;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests splitting a PHP file into members.
 */
#[CoversClass(MemberSplitter::class)]
#[CoversClass(Members::class)]
#[Group('bundle_class_generator')]
class MemberSplitterTest extends UnitTestCase {

  /**
   * Tests the members of a class with every kind of member.
   */
  public function testClass(): void {
    // Prepare.
    $code = <<<'PHP'
      <?php

      declare(strict_types=1);

      namespace Drupal\x\Entity;

      use Drupal\x\A;
      use Drupal\y\A as OtherA;

      /**
       * Doc.
       */
      #[Attr]
      #[Other(1)]
      final class Page extends Base implements
        AInterface,
        BInterface {

        use ATrait, BTrait;

        public const string ONE = '1', TWO = '2';

        protected string $first, $second;

        /**
         * Gets A.
         */
        public function getA(): string {
          return 'a';
        }

      }

      PHP;

    // Act.
    $members = new MemberSplitter()->split($code);

    // Assert.
    $this->assertInstanceOf(Members::class, $members);
    $this->assertSame([
      'import Drupal\x\A',
      'import Drupal\y\A as OtherA',
      'doc',
      'attributes',
      'declaration',
      'implements AInterface',
      'implements BInterface',
      'trait ATrait, BTrait',
      'const ONE, TWO',
      'property first, second',
      'method getA',
    ], array_keys($members->ranges));
    $this->assertSame('use Drupal\x\A;', $members->text('import Drupal\x\A'));
    $this->assertSame("/**\n * Doc.\n */", $members->text('doc'));
    $this->assertSame("#[Attr]\n#[Other(1)]", $members->text('attributes'));
    $this->assertSame('final class Page extends Base', $members->text('declaration'));
    $this->assertSame('BInterface', $members->text('implements BInterface'));
    $this->assertSame('  use ATrait, BTrait;', $members->text('trait ATrait, BTrait'));
    $this->assertSame("  /**\n   * Gets A.\n   */\n  public function getA(): string {\n    return 'a';\n  }", $members->text('method getA'));
    $this->assertTrue($members->hasImplements);
    $this->assertSame(",\n  ", $members->implementsSeparator);
    $this->assertSame($members->ranges['implements BInterface'][1], $members->implementsAt);
    $this->assertSame($members->ranges['import Drupal\y\A as OtherA'][1], $members->importsAt);
    $this->assertSame("}\n", substr($code, $members->bodyEnd));
  }

  /**
   * Tests the declaration and anchors of other class-like declarations.
   */
  #[DataProvider('dataProviderDeclaration')]
  public function testDeclaration(string $body, array $keys, string $declaration): void {
    // Prepare.
    $code = "<?php\n\nnamespace Drupal\\x;\n\n" . $body;

    // Act.
    $members = new MemberSplitter()->split($code);

    // Assert.
    $this->assertInstanceOf(Members::class, $members);
    $this->assertSame($keys, array_keys($members->ranges));
    $this->assertSame($declaration, $members->text('declaration'));
    $this->assertFalse($members->hasImplements);
    $this->assertSame(', ', $members->implementsSeparator);
    $this->assertSame($members->ranges['declaration'][1], $members->implementsAt);
    $this->assertSame(strlen("<?php\n\nnamespace Drupal\\x;"), $members->importsAt);
  }

  /**
   * Data provider for testDeclaration.
   */
  public static function dataProviderDeclaration(): \Iterator {
    yield 'interface with parents' => ["interface Foo extends A, B {\n\n  public function a(): void;\n\n}\n", ['declaration', 'method a'], 'interface Foo extends A, B'];
    yield 'interface' => ["interface Foo {\n}\n", ['declaration'], 'interface Foo'];
    yield 'trait' => ["trait Foo {\n}\n", ['declaration'], 'trait Foo'];
    yield 'enum' => ["enum Suit {\n\n  case Hearts;\n\n}\n", ['declaration', 'statement 0'], 'enum Suit'];
    yield 'class' => ["class Foo {\n}\n", ['declaration'], 'class Foo'];
  }

  /**
   * Tests code written on 1 line.
   */
  public function testSingleLine(): void {
    // Prepare.
    $code = '<?php namespace A; use B\C; class D { public function e(): void {} }';

    // Act.
    $members = new MemberSplitter()->split($code);

    // Assert.
    $this->assertInstanceOf(Members::class, $members);
    $this->assertSame([strpos($code, 'use B'), strlen('<?php namespace A; use B\C;')], $members->ranges['import B\C']);
    $this->assertSame(strpos($code, 'public function e'), $members->ranges['method e'][0]);
    $this->assertSame(strrpos($code, '}'), $members->bodyEnd);
  }

  /**
   * Tests code that does not hold exactly 1 declaration in 1 namespace.
   */
  #[DataProvider('dataProviderUnsplittable')]
  public function testUnsplittable(string $code): void {
    // Act.
    $members = new MemberSplitter()->split($code);

    // Assert.
    $this->assertNull($members);
  }

  /**
   * Data provider for testUnsplittable.
   */
  public static function dataProviderUnsplittable(): \Iterator {
    yield 'syntax error' => ["<?php\n\nnamespace A;\n\nclass {\n"];
    yield 'no namespace' => ["<?php\n\nclass A {\n}\n"];
    yield 'global namespace' => ["<?php\n\nnamespace {\n  class A {\n  }\n}\n"];
    yield '2 namespaces' => ["<?php\n\nnamespace A {\n  class B {\n  }\n}\n\nnamespace C {\n  class D {\n  }\n}\n"];
    yield 'no class' => ["<?php\n\nnamespace A;\n\nfunction b(): void {\n}\n"];
    yield '2 classes' => ["<?php\n\nnamespace A;\n\nclass B {\n}\n\nclass C {\n}\n"];
    yield 'grouped import' => ["<?php\n\nnamespace A;\n\nuse B\\{C, D};\n\nclass E {\n}\n"];
    yield 'not PHP' => ['plain text'];
  }

}
