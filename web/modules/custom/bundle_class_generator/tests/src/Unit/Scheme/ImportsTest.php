<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Scheme;

use Drupal\bundle_class_generator\Scheme\Imports;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests tracking the classes a generated file imports.
 */
#[CoversClass(Imports::class)]
#[Group('bundle_class_generator')]
class ImportsTest extends UnitTestCase {

  /**
   * Tests the names a file uses for classes and the imports it gets.
   *
   * @param list<string> $reserved
   *   Short names declared in the file's namespace.
   * @param list<array{0: string, 1?: string}> $calls
   *   The arguments of each name() call.
   * @param list<string> $expected_names
   *   The name each call returns.
   * @param list<string> $expected_lines
   *   The import lines.
   */
  #[DataProvider('dataProviderName')]
  public function testName(array $reserved, array $calls, array $expected_names, array $expected_lines): void {
    // Prepare.
    $imports = new Imports('Drupal\ct\Entity\Node', $reserved);

    // Act.
    $names = array_map(static fn(array $arguments): string => $imports->name(...$arguments), $calls);

    // Assert.
    $this->assertSame($expected_names, $names);
    $this->assertSame($expected_lines, $imports->lines());
  }

  /**
   * Data provider for testName.
   */
  public static function dataProviderName(): \Iterator {
    yield 'same namespace is not imported' => [
      [],
      [['Drupal\ct\Entity\Node\Page']],
      ['Page'],
      [],
    ];

    yield 'other namespace is imported' => [
      [],
      [['Drupal\node\NodeInterface']],
      ['NodeInterface'],
      ['Drupal\node\NodeInterface'],
    ];

    yield 'leading backslash is stripped' => [
      [],
      [['\Drupal\node\NodeInterface']],
      ['NodeInterface'],
      ['Drupal\node\NodeInterface'],
    ];

    yield 'global class is imported by its name' => [
      [],
      [['Exception']],
      ['Exception'],
      ['Exception'],
    ];

    yield 'reserved short name gets the default prefix' => [
      ['NodeInterface'],
      [['Drupal\node\NodeInterface']],
      ['UpstreamNodeInterface'],
      ['Drupal\node\NodeInterface as UpstreamNodeInterface'],
    ];

    yield 'reserved short name gets a given prefix' => [
      ['Page'],
      [['Drupal\ct_entity\Entity\Node\Page', 'CtEntity']],
      ['CtEntityPage'],
      ['Drupal\ct_entity\Entity\Node\Page as CtEntityPage'],
    ];

    yield 'short name taken by an earlier import' => [
      [],
      [['Drupal\node\NodeInterface'], ['Drupal\ct\NodeInterface', 'Ct']],
      ['NodeInterface', 'CtNodeInterface'],
      ['Drupal\ct\NodeInterface as CtNodeInterface', 'Drupal\node\NodeInterface'],
    ];

    yield 'repeated class keeps its first name' => [
      ['NodeInterface'],
      [['Drupal\node\NodeInterface'], ['Drupal\node\NodeInterface', 'Other']],
      ['UpstreamNodeInterface', 'UpstreamNodeInterface'],
      ['Drupal\node\NodeInterface as UpstreamNodeInterface'],
    ];

    yield 'imports are sorted case-insensitively' => [
      [],
      [['Drupal\link\LinkItemInterface'], ['Drupal\Core\Entity\EntityInterface'], ['Drupal\bundle_class_generator\Attribute\ReadsField']],
      ['LinkItemInterface', 'EntityInterface', 'ReadsField'],
      ['Drupal\bundle_class_generator\Attribute\ReadsField', 'Drupal\Core\Entity\EntityInterface', 'Drupal\link\LinkItemInterface'],
    ];
  }

  /**
   * Tests importing a class under a given alias.
   */
  public function testAlias(): void {
    // Prepare.
    $imports = new Imports('Drupal\Tests\ct\Unit', ['CtFieldAccessorTest']);

    // Act.
    $alias = $imports->alias('\Drupal\ct\Entity\Node\Page', 'NodePage');
    $name = $imports->name('Drupal\ct\Entity\Node\Page');
    $plain = $imports->alias('Drupal\ct\Entity\Paragraph\Card', 'Card');

    // Assert.
    $this->assertSame('NodePage', $alias);
    $this->assertSame('NodePage', $name);
    $this->assertSame('Card', $plain);
    $this->assertSame(['Drupal\ct\Entity\Node\Page as NodePage', 'Drupal\ct\Entity\Paragraph\Card'], $imports->lines());
  }

}
