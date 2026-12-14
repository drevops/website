<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Analysis;

/**
 * Lays out rows as an aligned text table or a Markdown table.
 */
final class TextTable {

  /**
   * Renders a table.
   *
   * @param list<string> $headers
   *   The column headers.
   * @param list<list<string>> $rows
   *   The rows, each with 1 cell per header.
   * @param bool $markdown
   *   Whether to render a Markdown table.
   */
  public static function render(array $headers, array $rows, bool $markdown = FALSE): string {
    if ($markdown) {
      $lines = ['| ' . implode(' | ', $headers) . ' |', '|' . str_repeat('---|', count($headers))];

      foreach ($rows as $row) {
        $lines[] = '| ' . implode(' | ', array_map(static fn(string $cell): string => str_replace('|', '\\|', $cell), $row)) . ' |';
      }

      return implode("\n", $lines) . "\n";
    }

    $widths = array_map(mb_strlen(...), $headers);

    foreach ($rows as $row) {
      foreach ($row as $index => $cell) {
        $widths[$index] = max($widths[$index], mb_strlen($cell));
      }
    }

    $lines = [];

    foreach ([$headers, array_map(static fn(int $width): string => str_repeat('-', $width), $widths), ...$rows] as $row) {
      $cells = [];

      foreach ($row as $index => $cell) {
        $cells[] = $cell . str_repeat(' ', $widths[$index] - mb_strlen($cell));
      }

      $lines[] = rtrim(implode('  ', $cells));
    }

    return implode("\n", $lines) . "\n";
  }

}
