<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Generator;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Core\Entity\EntityInterface;
use Drupal\link\LinkItemInterface;
use Drupal\bundle_class_generator\Generator\TwigExtension;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;

/**
 * Tests the filters the generator templates use.
 */
#[CoversClass(TwigExtension::class)]
#[Group('bundle_class_generator')]
class TwigExtensionTest extends UnitTestCase {

  /**
   * Tests the extension registers its filters.
   */
  public function testGetFilters(): void {
    // Act.
    $filters = new TwigExtension()->getFilters();

    // Assert.
    $this->assertSame(['bcg_wrap', 'bcg_sentence', 'bcg_sort_imports'], array_map(static fn(TwigFilter $filter): string => $filter->getName(), $filters));
  }

  /**
   * Tests the filters through a Twig environment.
   */
  #[DataProvider('dataProviderFilters')]
  public function testFilters(string $template, array $variables, string $expected): void {
    // Prepare.
    $twig = new Environment(new ArrayLoader(['test' => $template]), ['autoescape' => FALSE]);
    $twig->addExtension(new TwigExtension());

    // Act.
    $actual = $twig->render('test', $variables);

    // Assert.
    $this->assertSame($expected, $actual);
  }

  /**
   * Data provider for testFilters.
   */
  public static function dataProviderFilters(): \Iterator {
    yield 'wrap' => ['{{ text|bcg_wrap(" * ") }}', ['text' => 'Short.'], ' * Short.'];
    yield 'sentence' => ['{{ words|bcg_sentence("or") }}', ['words' => ['a', 'b', 'c']], 'a, b or c'];
    yield 'sort imports' => ['{{ imports|bcg_sort_imports|join(",") }}', ['imports' => ['b\B', 'A\A', 'b\B']], 'A\A,b\B'];
  }

  /**
   * Tests sorting imports.
   *
   * @param list<string> $imports
   *   The imports.
   * @param list<string> $expected
   *   The sorted, unique imports.
   */
  #[DataProvider('dataProviderSortImports')]
  public function testSortImports(array $imports, array $expected): void {
    // Act.
    $actual = TwigExtension::sortImports($imports);

    // Assert.
    $this->assertSame($expected, $actual);
  }

  /**
   * Data provider for testSortImports.
   */
  public static function dataProviderSortImports(): \Iterator {
    yield 'empty' => [[], []];
    yield 'case-insensitive order' => [[LinkItemInterface::class, EntityInterface::class, ReadsField::class], [ReadsField::class, EntityInterface::class, LinkItemInterface::class]];
    yield 'duplicates removed and reindexed' => [['B', 'A', 'B', 'A'], ['A', 'B']];
    yield 'aliases kept' => [['Drupal\node\NodeInterface as UpstreamNodeInterface', 'Drupal\ct\Page'], ['Drupal\ct\Page', 'Drupal\node\NodeInterface as UpstreamNodeInterface']];
  }

  /**
   * Tests wrapping text with a prefix.
   */
  #[DataProvider('dataProviderWrap')]
  public function testWrap(string $text, string $prefix, string $expected): void {
    // Act.
    $actual = TwigExtension::wrap($text, $prefix);

    // Assert.
    $this->assertSame($expected, $actual);
  }

  /**
   * Data provider for testWrap.
   */
  public static function dataProviderWrap(): \Iterator {
    yield 'short line' => ['Implements X.', ' * ', ' * Implements X.'];
    yield 'empty text keeps the trimmed prefix' => ['', '   *   ', '   *'];
    yield 'wrapped at 80 characters' => [
      'Implements \Drupal\ct_entity\Entity\BannerFieldInterface by reading field_c_n_banner_background, field_c_n_banner_featured_image and field_c_n_banner_type.',
      ' * ',
      " * Implements \\Drupal\\ct_entity\\Entity\\BannerFieldInterface by reading\n * field_c_n_banner_background, field_c_n_banner_featured_image and\n * field_c_n_banner_type.",
    ];
    yield 'long word is cut' => [str_repeat('a', 80), ' * ', ' * ' . str_repeat('a', 77) . "\n * aaa"];
  }

  /**
   * Tests joining words into an English list.
   *
   * @param list<string> $words
   *   The words.
   * @param string|null $conjunction
   *   The conjunction, or NULL for the default.
   * @param string $expected
   *   The list.
   */
  #[DataProvider('dataProviderSentence')]
  public function testSentence(array $words, ?string $conjunction, string $expected): void {
    // Act.
    $actual = $conjunction === NULL ? TwigExtension::sentence($words) : TwigExtension::sentence($words, $conjunction);

    // Assert.
    $this->assertSame($expected, $actual);
  }

  /**
   * Data provider for testSentence.
   */
  public static function dataProviderSentence(): \Iterator {
    yield 'empty' => [[], NULL, ''];
    yield 'single' => [['content items'], NULL, 'content items'];
    yield 'pair' => [['content items', 'paragraphs'], NULL, 'content items and paragraphs'];
    yield 'triple' => [["'a'", "'b'", "'c'"], NULL, "'a', 'b' and 'c'"];
    yield 'custom conjunction' => [['a', 'b'], 'or', 'a or b'];
  }

}
