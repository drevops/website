<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Merge;

use Drupal\bundle_class_generator\Merge\MemberState;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests classifying a member by its disk, recorded and rendered hashes.
 */
#[CoversClass(MemberState::class)]
#[Group('bundle_class_generator')]
class MemberStateTest extends UnitTestCase {

  /**
   * Tests every combination of hashes.
   */
  #[DataProvider('dataProviderOf')]
  public function testOf(?string $disk, ?string $record, ?string $render, ?string $expected): void {
    // Act.
    $state = MemberState::of($disk, $record, $render);

    // Assert.
    $this->assertSame($expected, $state);
  }

  /**
   * Data provider for testOf.
   */
  public static function dataProviderOf(): \Iterator {
    yield 'nowhere' => [NULL, 'r', NULL, NULL];
    yield 'new' => [NULL, NULL, 'n', MemberState::NEW];
    yield 'missing' => [NULL, 'r', 'n', MemberState::MISSING];
    yield 'custom' => ['d', NULL, NULL, MemberState::CUSTOM];
    yield 'obsolete' => ['r', 'r', NULL, MemberState::OBSOLETE];
    yield 'obsolete modified' => ['d', 'r', NULL, MemberState::OBSOLETE_MODIFIED];
    yield 'current' => ['n', 'r', 'n', MemberState::CURRENT];
    yield 'current without record' => ['n', NULL, 'n', MemberState::CURRENT];
    yield 'modified without record' => ['d', NULL, 'n', MemberState::MODIFIED];
    yield 'stale' => ['r', 'r', 'n', MemberState::STALE];
    yield 'modified' => ['d', 'r', 'r', MemberState::MODIFIED];
    yield 'conflict' => ['d', 'r', 'n', MemberState::CONFLICT];
  }

  /**
   * Tests which states count as edits.
   */
  #[DataProvider('dataProviderIsEdit')]
  public function testIsEdit(string $state, bool $expected): void {
    // Act.
    $is_edit = MemberState::isEdit($state);

    // Assert.
    $this->assertSame($expected, $is_edit);
  }

  /**
   * Data provider for testIsEdit.
   */
  public static function dataProviderIsEdit(): \Iterator {
    yield 'modified' => [MemberState::MODIFIED, TRUE];
    yield 'conflict' => [MemberState::CONFLICT, TRUE];
    yield 'obsolete modified' => [MemberState::OBSOLETE_MODIFIED, TRUE];
    yield 'current' => [MemberState::CURRENT, FALSE];
    yield 'stale' => [MemberState::STALE, FALSE];
    yield 'custom' => [MemberState::CUSTOM, FALSE];
    yield 'missing' => [MemberState::MISSING, FALSE];
    yield 'obsolete' => [MemberState::OBSOLETE, FALSE];
  }

}
