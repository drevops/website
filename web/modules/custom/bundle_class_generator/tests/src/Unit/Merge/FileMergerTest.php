<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Merge;

use Drupal\bundle_class_generator\Merge\FileMerger;
use Drupal\bundle_class_generator\Merge\MemberSplitter;
use Drupal\bundle_class_generator\Merge\MemberState;
use Drupal\bundle_class_generator\Merge\Members;
use Drupal\bundle_class_generator\Merge\Merged;
use Drupal\bundle_class_generator\Merge\MergePolicy;
use Drupal\Tests\UnitTestCase;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests merging a new render with the file on disk.
 */
#[CoversClass(FileMerger::class)]
#[CoversClass(Merged::class)]
#[Group('bundle_class_generator')]
class FileMergerTest extends UnitTestCase {

  /**
   * Tests merging a file the plan produces.
   *
   * @param string $render
   *   The new render.
   * @param string|null $disk
   *   The file on disk.
   * @param string|null $recorded
   *   The file the record was taken from, or NULL for no record.
   * @param \Drupal\bundle_class_generator\Merge\MergePolicy $policy
   *   The policy.
   * @param string $state
   *   The expected file state.
   * @param string|null $content
   *   The expected content.
   * @param array<string, string> $members
   *   The expected member states.
   * @param list<string> $failures
   *   The expected failures.
   */
  #[DataProvider('dataProviderMerge')]
  public function testMerge(string $render, ?string $disk, ?string $recorded, MergePolicy $policy, string $state, ?string $content, array $members = [], array $failures = []): void {
    // Prepare.
    $record = $recorded === NULL ? NULL : self::record($recorded);

    // Act.
    $merged = new FileMerger()->merge($render, $disk, $record, $policy);

    // Assert.
    $this->assertSame($state, $merged->state);
    $this->assertSame($content, $merged->content);
    $this->assertSame($members, $merged->members);
    $this->assertSame($failures, $merged->failures);
  }

  /**
   * Data provider for testMerge.
   */
  public static function dataProviderMerge(): \Iterator {
    $base = self::build();
    $edited = self::build(['members' => [self::method('getA', 'edited')]]);
    $changed = self::build(['members' => [self::method('getA', 'changed')]]);
    $two = self::build(['members' => [self::method('getA', 'a'), self::method('getB', 'b')]]);
    $edited_two = self::build(['members' => [self::method('getA', 'edited'), self::method('getB', 'b')]]);
    $edited_both = self::build(['members' => [self::method('getA', 'edited'), self::method('getB', 'edited')]]);
    $keep = new MergePolicy();
    $overwrite = new MergePolicy(MergePolicy::OVERWRITE);
    $fail = new MergePolicy(MergePolicy::FAIL);
    $keep_deleted = new MergePolicy(missing: MergePolicy::KEEP_DELETED);
    $keep_obsolete = new MergePolicy(obsolete: MergePolicy::KEEP);
    $unparsable = "<?php\n\nreturn 1;\n";
    $user = "  public function getUser(): ?UserInterface {\n    return NULL;\n  }";
    $user_edited = "  public function getUser(): ?UserInterface {\n    return \$this->user;\n  }";
    $with_user = self::build(['imports' => ['Drupal\x\A', UserInterface::class], 'members' => [self::method('getA', 'a'), $user]]);
    $with_user_edited = self::build(['imports' => ['Drupal\x\A', UserInterface::class], 'members' => [self::method('getA', 'a'), $user_edited]]);
    $kept_user = self::build(['imports' => [UserInterface::class, 'Drupal\x\A'], 'members' => [self::method('getA', 'a'), $user_edited]]);

    yield 'obsolete import kept for a kept method' => [$base, $with_user_edited, $with_user, $keep, MemberState::CONFLICT, $kept_user, ['import Drupal\user\UserInterface' => MemberState::OBSOLETE, 'method getUser' => MemberState::OBSOLETE_MODIFIED]];

    yield 'current' => [$base, $base, $base, $keep, MemberState::CURRENT, $base];
    yield 'trailing whitespace is an edit' => [$base, str_replace('{', "{  ", $base), NULL, $keep, MemberState::MODIFIED, str_replace('getA(): string {', 'getA(): string {  ', $base), ['method getA' => MemberState::MODIFIED]];
    yield 'stale' => [$changed, $base, $base, $keep, MemberState::STALE, $changed];
    yield 'new' => [$base, NULL, NULL, $keep, MemberState::NEW, $base];
    yield 'missing, restored' => [$base, NULL, $base, $keep, MemberState::MISSING, $base];
    yield 'missing, kept deleted' => [$base, NULL, $base, $keep_deleted, MemberState::MISSING, NULL];

    yield 'modified without record, kept' => [$base, $edited, NULL, $keep, MemberState::MODIFIED, $edited, ['method getA' => MemberState::MODIFIED]];
    yield 'modified, kept' => [$base, $edited, $base, $keep, MemberState::MODIFIED, $edited, ['method getA' => MemberState::MODIFIED]];
    yield 'modified, overwritten' => [$base, $edited, $base, $overwrite, MemberState::MODIFIED, $base, ['method getA' => MemberState::MODIFIED]];
    yield 'modified, failed' => [$base, $edited, $base, $fail, MemberState::MODIFIED, $edited, ['method getA' => MemberState::MODIFIED], ['method getA is modified']];
    yield 'conflict, kept' => [$changed, $edited, $base, $keep, MemberState::CONFLICT, $edited, ['method getA' => MemberState::CONFLICT]];
    yield 'conflict, overwritten' => [$changed, $edited, $base, $overwrite, MemberState::CONFLICT, $changed, ['method getA' => MemberState::CONFLICT]];
    yield 'conflict, failed' => [$changed, $edited, $base, $fail, MemberState::CONFLICT, $edited, ['method getA' => MemberState::CONFLICT], ['method getA is conflict']];

    yield 'stale member beside an edit' => [
      self::build(['members' => [self::method('getA', 'a'), self::method('getB', 'changed')]]),
      $edited_two,
      $two,
      $keep,
      MemberState::CONFLICT,
      self::build(['members' => [self::method('getA', 'edited'), self::method('getB', 'changed')]]),
      ['method getA' => MemberState::MODIFIED, 'method getB' => MemberState::STALE],
    ];
    yield 'custom member' => [
      $base,
      $two,
      $base,
      $keep,
      MemberState::MODIFIED,
      $two,
      ['method getB' => MemberState::CUSTOM],
    ];
    yield 'custom member in an empty body' => [
      self::build(['members' => []]),
      self::build(['members' => [self::method('getB', 'b')]]),
      NULL,
      $keep,
      MemberState::MODIFIED,
      self::build(['members' => [self::method('getB', 'b')]]),
      ['method getB' => MemberState::CUSTOM],
    ];
    yield 'missing member, restored' => [$two, $base, $two, $keep, MemberState::MODIFIED, $two, ['method getB' => MemberState::MISSING]];
    yield 'missing member, kept deleted' => [$two, $base, $two, $keep_deleted, MemberState::MODIFIED, $base, ['method getB' => MemberState::MISSING]];
    yield 'obsolete member, deleted' => [$base, $edited_two, $two, $keep, MemberState::CONFLICT, $edited, ['method getA' => MemberState::MODIFIED, 'method getB' => MemberState::OBSOLETE]];
    yield 'obsolete member, kept' => [$base, $edited_two, $two, $keep_obsolete, MemberState::CONFLICT, $edited_two, ['method getA' => MemberState::MODIFIED, 'method getB' => MemberState::OBSOLETE]];
    yield 'obsolete edited member, kept' => [$base, $edited_both, $two, $keep, MemberState::CONFLICT, $edited_both, ['method getA' => MemberState::MODIFIED, 'method getB' => MemberState::OBSOLETE_MODIFIED]];
    yield 'obsolete edited member, overwritten' => [$base, $edited_both, $two, $overwrite, MemberState::CONFLICT, $base, ['method getA' => MemberState::MODIFIED, 'method getB' => MemberState::OBSOLETE_MODIFIED]];
    yield 'obsolete edited member, failed' => [
      $base,
      $edited_both,
      $two,
      $fail,
      MemberState::CONFLICT,
      $edited_both,
      ['method getA' => MemberState::MODIFIED, 'method getB' => MemberState::OBSOLETE_MODIFIED],
      ['method getA is modified', 'method getB is obsolete-modified'],
    ];

    yield 'custom import, sorted in' => [
      self::build(['imports' => ['Drupal\x\B']]),
      self::build(['imports' => ['Drupal\x\A', 'Drupal\x\B']]),
      NULL,
      $keep,
      MemberState::MODIFIED,
      self::build(['imports' => ['Drupal\x\A', 'Drupal\x\B']]),
      ['import Drupal\x\A' => MemberState::CUSTOM],
    ];
    yield 'custom import into a file without imports' => [
      self::build(['imports' => []]),
      self::build(['imports' => ['Drupal\y\C']]),
      NULL,
      $keep,
      MemberState::MODIFIED,
      self::build(['imports' => ['Drupal\y\C']]),
      ['import Drupal\y\C' => MemberState::CUSTOM],
    ];
    yield 'new import' => [
      self::build(['imports' => ['Drupal\x\A', 'Drupal\x\B']]),
      $edited,
      $base,
      $keep,
      MemberState::CONFLICT,
      self::build(['imports' => ['Drupal\x\A', 'Drupal\x\B'], 'members' => [self::method('getA', 'edited')]]),
      ['import Drupal\x\B' => MemberState::NEW, 'method getA' => MemberState::MODIFIED],
    ];
    yield 'every import kept deleted' => [
      $base,
      self::build(['imports' => []]),
      $base,
      $keep_deleted,
      MemberState::MODIFIED,
      self::build(['imports' => []]),
      ['import Drupal\x\A' => MemberState::MISSING],
    ];

    yield 'custom interface, appended' => [
      $base,
      self::build(['implements' => ['AInterface', 'CInterface']]),
      $base,
      $keep,
      MemberState::MODIFIED,
      self::build(['implements' => ['AInterface', 'CInterface']]),
      ['implements CInterface' => MemberState::CUSTOM],
    ];
    yield 'custom interface on a class without interfaces' => [
      self::build(['implements' => []]),
      self::build(['implements' => ['CInterface']]),
      NULL,
      $keep,
      MemberState::MODIFIED,
      self::build(['implements' => ['CInterface']]),
      ['implements CInterface' => MemberState::CUSTOM],
    ];
    yield 'every interface kept deleted' => [
      $base,
      self::build(['implements' => []]),
      $base,
      $keep_deleted,
      MemberState::MODIFIED,
      self::build(['implements' => []]),
      ['implements AInterface' => MemberState::MISSING],
    ];

    yield 'docblock kept from disk' => [
      self::build(['doc' => NULL, 'attributes' => '#[Attr]']),
      self::build(['attributes' => '#[Attr]']),
      NULL,
      $keep,
      MemberState::MODIFIED,
      self::build(['attributes' => '#[Attr]']),
      ['doc' => MemberState::CUSTOM],
    ];
    yield 'attributes kept from disk' => [
      $base,
      self::build(['attributes' => '#[Attr]']),
      $base,
      $keep,
      MemberState::MODIFIED,
      self::build(['attributes' => '#[Attr]']),
      ['attributes' => MemberState::CUSTOM],
    ];
    yield 'docblock and attributes kept from disk' => [
      self::build(['doc' => NULL]),
      self::build(['attributes' => '#[Attr]']),
      NULL,
      $keep,
      MemberState::MODIFIED,
      self::build(['attributes' => '#[Attr]']),
      ['doc' => MemberState::CUSTOM, 'attributes' => MemberState::CUSTOM],
    ];
    yield 'edited docblock' => [
      $base,
      self::build(['doc' => "/**\n * Edited.\n */"]),
      $base,
      $keep,
      MemberState::MODIFIED,
      self::build(['doc' => "/**\n * Edited.\n */"]),
      ['doc' => MemberState::MODIFIED],
    ];

    yield 'unparsable render, kept' => [$unparsable, $base, NULL, $keep, MemberState::MODIFIED, $base];
    yield 'unparsable disk, overwritten' => [$base, $unparsable, NULL, $overwrite, MemberState::MODIFIED, $base];
    yield 'unparsable disk, failed' => [$base, $unparsable, $base, $fail, MemberState::MODIFIED, $unparsable, [], ['(file) is modified']];
  }

  /**
   * Tests retiring a file the plan no longer produces.
   */
  #[DataProvider('dataProviderRetire')]
  public function testRetire(string $disk, MergePolicy $policy, string $state, ?string $content, array $failures): void {
    // Act.
    $merged = new FileMerger(new MemberSplitter())->retire($disk, self::record(self::build()), $policy);

    // Assert.
    $this->assertSame($state, $merged->state);
    $this->assertSame($content, $merged->content);
    $this->assertSame([], $merged->members);
    $this->assertSame($failures, $merged->failures);
  }

  /**
   * Data provider for testRetire.
   */
  public static function dataProviderRetire(): \Iterator {
    $base = self::build();
    $edited = self::build(['members' => [self::method('getA', 'edited')]]);

    yield 'unedited, deleted' => [$base, new MergePolicy(), MemberState::OBSOLETE, NULL, []];
    yield 'unedited, kept' => [$base, new MergePolicy(obsolete: MergePolicy::KEEP), MemberState::OBSOLETE, $base, []];
    yield 'edited, kept' => [$edited, new MergePolicy(), MemberState::OBSOLETE_MODIFIED, $edited, []];
    yield 'edited, overwritten' => [$edited, new MergePolicy(MergePolicy::OVERWRITE), MemberState::OBSOLETE_MODIFIED, NULL, []];
    yield 'edited, failed' => [$edited, new MergePolicy(MergePolicy::FAIL), MemberState::OBSOLETE_MODIFIED, $edited, ['(file) is obsolete-modified']];
  }

  /**
   * Builds a file in the layout the templates render.
   *
   * @param array<string, mixed> $overrides
   *   Parts that differ from the defaults: 'imports', 'doc', 'attributes',
   *   'implements' and 'members'.
   */
  protected static function build(array $overrides = []): string {
    $parts = $overrides + [
      'imports' => ['Drupal\x\A'],
      'doc' => "/**\n * Doc.\n */",
      'attributes' => NULL,
      'implements' => ['AInterface'],
      'members' => [self::method('getA', 'a')],
    ];
    $code = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Drupal\\x;\n\n";

    if ($parts['imports'] !== []) {
      $code .= implode('', array_map(static fn(string $import): string => 'use ' . $import . ";\n", $parts['imports'])) . "\n";
    }

    $code .= $parts['doc'] === NULL ? '' : $parts['doc'] . "\n";
    $code .= $parts['attributes'] === NULL ? '' : $parts['attributes'] . "\n";
    $code .= 'class Page extends Base' . ($parts['implements'] === [] ? '' : ' implements ' . implode(', ', $parts['implements'])) . " {\n";
    $code .= $parts['members'] === [] ? '' : "\n" . implode("\n\n", $parts['members']) . "\n\n";

    return $code . "}\n";
  }

  /**
   * Builds a method returning a string.
   */
  protected static function method(string $name, string $value): string {
    return sprintf("  public function %s(): string {\n    return '%s';\n  }", $name, $value);
  }

  /**
   * Records the hashes of a file.
   *
   * @return array{hash: string, members: array<string, string>}
   *   The record.
   */
  protected static function record(string $code): array {
    return ['hash' => Members::hash($code), 'members' => new MemberSplitter()->split($code)?->hashes() ?? []];
  }

}
