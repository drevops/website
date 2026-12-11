<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Merge;

use Drupal\bundle_class_generator\Merge\Members;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests reading and hashing the members of a file.
 */
#[CoversClass(Members::class)]
#[Group('bundle_class_generator')]
class MembersTest extends UnitTestCase {

  /**
   * Tests the text and hash of each member.
   */
  public function testTextAndHashes(): void {
    // Prepare.
    $members = new Members('abcdef', ['first' => [0, 2], 'second' => [2, 6]], 0, 0, FALSE, ', ', 6);

    // Act.
    $first = $members->text('first');
    $second = $members->text('second');
    $hashes = $members->hashes();

    // Assert.
    $this->assertSame('ab', $first);
    $this->assertSame('cdef', $second);
    $this->assertSame(['first' => Members::hash('ab'), 'second' => Members::hash('cdef')], $hashes);
  }

  /**
   * Tests texts that hash the same.
   */
  #[DataProvider('dataProviderHash')]
  public function testHash(string $a, string $b, bool $same): void {
    // Act.
    $hash_a = Members::hash($a);
    $hash_b = Members::hash($b);

    // Assert.
    $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $hash_a);
    $this->assertSame($same, $hash_a === $hash_b);
  }

  /**
   * Data provider for testHash.
   */
  public static function dataProviderHash(): \Iterator {
    yield 'identical' => ["a\nb", "a\nb", TRUE];
    yield 'line endings' => ["a\r\nb", "a\nb", TRUE];
    yield 'trailing whitespace, which a string literal can hold' => ["a  \nb\t", "a\nb", FALSE];
    yield 'surrounding newlines' => ["\n\na\nb\n", "a\nb", TRUE];
    yield 'indentation' => ["  a\nb", "a\nb", FALSE];
    yield 'content' => ["a\nc", "a\nb", FALSE];
  }

}
