<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Merge;

use Drupal\bundle_class_generator\Merge\MergePolicy;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the policy for edited, deleted and obsolete generated code.
 */
#[CoversClass(MergePolicy::class)]
#[Group('bundle_class_generator')]
class MergePolicyTest extends UnitTestCase {

  /**
   * Tests the defaults.
   */
  public function testDefaults(): void {
    // Act.
    $policy = new MergePolicy();

    // Assert.
    $this->assertSame(MergePolicy::KEEP, $policy->modified);
    $this->assertSame(MergePolicy::RESTORE, $policy->missing);
    $this->assertSame(MergePolicy::DELETE, $policy->obsolete);
  }

  /**
   * Tests accepted values.
   */
  #[DataProvider('dataProviderValid')]
  public function testValid(string $modified, string $missing, string $obsolete): void {
    // Act.
    $policy = new MergePolicy($modified, $missing, $obsolete);

    // Assert.
    $this->assertSame([$modified, $missing, $obsolete], [$policy->modified, $policy->missing, $policy->obsolete]);
  }

  /**
   * Data provider for testValid.
   */
  public static function dataProviderValid(): \Iterator {
    yield 'overwrite' => [MergePolicy::OVERWRITE, MergePolicy::KEEP_DELETED, MergePolicy::KEEP];
    yield 'fail' => [MergePolicy::FAIL, MergePolicy::RESTORE, MergePolicy::DELETE];
  }

  /**
   * Tests rejected values.
   */
  #[DataProvider('dataProviderInvalid')]
  public function testInvalid(string $modified, string $missing, string $obsolete, string $message): void {
    // Assert.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage($message);

    // Act.
    new MergePolicy($modified, $missing, $obsolete);
  }

  /**
   * Data provider for testInvalid.
   */
  public static function dataProviderInvalid(): \Iterator {
    yield 'modified' => ['delete', MergePolicy::RESTORE, MergePolicy::DELETE, '--modified is "delete". Use keep, overwrite, fail.'];
    yield 'missing' => [MergePolicy::KEEP, 'keep', MergePolicy::DELETE, '--missing is "keep". Use restore, keep-deleted.'];
    yield 'obsolete' => [MergePolicy::KEEP, MergePolicy::RESTORE, 'fail', '--obsolete is "fail". Use delete, keep.'];
  }

}
