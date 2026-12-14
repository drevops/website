<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Generator;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Adds the filters the generator templates use to lay out docblocks.
 */
final class TwigExtension extends AbstractExtension {

  /**
   * The width docblock text wraps at.
   */
  public const int WIDTH = 80;

  /**
   * {@inheritdoc}
   */
  public function getFilters(): array {
    return [
      new TwigFilter('bcg_wrap', self::wrap(...)),
      new TwigFilter('bcg_sentence', self::sentence(...)),
      new TwigFilter('bcg_sort_imports', self::sortImports(...)),
    ];
  }

  /**
   * Sorts import statements case-insensitively and removes duplicates.
   *
   * @param list<string> $imports
   *   The imported names, each optionally followed by ' as <alias>'.
   *
   * @return list<string>
   *   The sorted, unique imports.
   */
  public static function sortImports(array $imports): array {
    $imports = array_values(array_unique($imports));
    usort($imports, strcasecmp(...));

    return $imports;
  }

  /**
   * Wraps text at 80 characters, prefixing every line.
   */
  public static function wrap(string $text, string $prefix): string {
    $lines = explode("\n", wordwrap($text, self::WIDTH - strlen($prefix), "\n", TRUE));

    return implode("\n", array_map(static fn(string $line): string => rtrim($prefix . $line), $lines));
  }

  /**
   * Joins words into an English list, such as 'a, b and c'.
   *
   * @param list<string> $words
   *   The words.
   * @param string $conjunction
   *   The word before the last item.
   */
  public static function sentence(array $words, string $conjunction = 'and'): string {
    $last = array_pop($words);

    return $words === [] ? (string) $last : implode(', ', $words) . ' ' . $conjunction . ' ' . $last;
  }

}
