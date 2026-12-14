<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Merge;

/**
 * The members of 1 PHP file and where each sits in its code.
 *
 * Every range is a pair of byte offsets: the start of the first line and the
 * position after the last character. Body ranges include the indentation and
 * the comments above a member.
 */
final readonly class Members {

  /**
   * Constructs the members.
   *
   * @param string $code
   *   The code the offsets point into.
   * @param array<string, array{int, int}> $ranges
   *   The range of each member, keyed by member key, in code order.
   * @param int $importsAt
   *   Where new imports go: the end of the last import, or of the namespace
   *   statement when the file has no import.
   * @param int $implementsAt
   *   Where new interfaces go: the end of the last implemented or extended
   *   name, or of the declaration when it has none.
   * @param bool $hasImplements
   *   Whether the declaration already lists interfaces.
   * @param string $implementsSeparator
   *   The text between 2 listed interfaces.
   * @param int $bodyEnd
   *   The start of the line holding the closing brace of the class.
   */
  public function __construct(
    public string $code,
    public array $ranges,
    public int $importsAt,
    public int $implementsAt,
    public bool $hasImplements,
    public string $implementsSeparator,
    public int $bodyEnd,
  ) {}

  /**
   * Gets the text of a member.
   */
  public function text(string $key): string {
    [$start, $end] = $this->ranges[$key];

    return substr($this->code, $start, $end - $start);
  }

  /**
   * Hashes the text of every member.
   *
   * @return array<string, string>
   *   The hashes, keyed by member key.
   */
  public function hashes(): array {
    $hashes = [];

    foreach (array_keys($this->ranges) as $key) {
      $hashes[$key] = self::hash($this->text($key));
    }

    return $hashes;
  }

  /**
   * Hashes text, ignoring line endings and the newlines around it.
   *
   * Whitespace inside a line counts, because it can sit in a string literal.
   */
  public static function hash(string $text): string {
    return substr(hash('sha256', trim(str_replace("\r\n", "\n", $text), "\n")), 0, 16);
  }

}
