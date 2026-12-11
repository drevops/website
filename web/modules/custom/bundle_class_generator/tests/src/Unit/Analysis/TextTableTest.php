<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Analysis;

use Drupal\bundle_class_generator\Analysis\TextTable;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests laying out rows as text and Markdown tables.
 */
#[CoversClass(TextTable::class)]
#[Group('bundle_class_generator')]
class TextTableTest extends UnitTestCase {

  /**
   * Tests rendering a table.
   *
   * @param list<string> $headers
   *   The headers.
   * @param list<list<string>> $rows
   *   The rows.
   * @param bool $markdown
   *   Whether to render Markdown.
   * @param string $expected
   *   The expected output.
   */
  #[DataProvider('dataProviderRender')]
  public function testRender(array $headers, array $rows, bool $markdown, string $expected): void {
    $this->assertSame($expected, TextTable::render($headers, $rows, $markdown));
  }

  /**
   * Data provider for testRender.
   */
  public static function dataProviderRender(): \Iterator {
    yield 'text, aligned to the widest cell' => [
      ['Name', 'Value'],
      [['a', '[TEST] long value'], ['longer name', 'b']],
      FALSE,
      "Name         Value\n-----------  -----------------\na            [TEST] long value\nlonger name  b\n",
    ];
    yield 'text, multibyte cells' => [
      ['Ü', 'X'],
      [['äöü', 'é']],
      FALSE,
      "Ü    X\n---  -\näöü  é\n",
    ];
    yield 'text, no rows' => [
      ['Field', 'Bundles'],
      [],
      FALSE,
      "Field  Bundles\n-----  -------\n",
    ];
    yield 'markdown, pipes escaped' => [
      ['Name', 'Value'],
      [['a|b', '[TEST] value'], ['c', '']],
      TRUE,
      "| Name | Value |\n|---|---|\n| a\\|b | [TEST] value |\n| c |  |\n",
    ];
    yield 'markdown, no rows' => [
      ['Field'],
      [],
      TRUE,
      "| Field |\n|---|\n",
    ];
  }

}
