<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Merge;

/**
 * Merges a new render with the file on disk, member by member.
 *
 * Each member takes the render or the disk version by its state and the
 * policy. The render supplies the layout, so a file with only current and
 * stale members comes out identical to the render.
 */
final readonly class FileMerger {

  /**
   * Takes the new render.
   */
  private const string RENDER = 'render';

  /**
   * Takes the disk version.
   */
  private const string DISK = 'disk';

  /**
   * Leaves the member or file out.
   */
  private const string NONE = 'none';

  /**
   * Stops on the member or file.
   */
  private const string FAIL = 'fail';

  public function __construct(
    protected MemberSplitter $memberSplitter = new MemberSplitter(),
  ) {}

  /**
   * Merges a file the plan produces.
   *
   * @param string $render
   *   The new render.
   * @param string|null $disk
   *   The file on disk, or NULL when it is absent.
   * @param array{hash: string, members: array<string, string>}|null $record
   *   The hashes recorded when the file was last generated, or NULL.
   * @param \Drupal\bundle_class_generator\Merge\MergePolicy $policy
   *   The policy.
   */
  public function merge(string $render, ?string $disk, ?array $record, MergePolicy $policy): Merged {
    $state = (string) MemberState::of($disk === NULL ? NULL : Members::hash($disk), $record['hash'] ?? NULL, Members::hash($render));
    $decision = $this->decide($state, $policy);

    if (!MemberState::isEdit($state)) {
      return new Merged($state, $decision === self::NONE ? NULL : $render);
    }

    $new = $this->memberSplitter->split($render);
    $old = $this->memberSplitter->split((string) $disk);

    if (!$new instanceof Members || !$old instanceof Members) {
      return new Merged($state, $decision === self::RENDER ? $render : $disk, [], $decision === self::FAIL ? ['(file) is ' . $state] : []);
    }

    return $this->mergeMembers($state, $new, $old, $record['members'] ?? [], $policy);
  }

  /**
   * Decides what happens to a file the plan no longer produces.
   *
   * @param string $disk
   *   The file on disk.
   * @param array{hash: string, members: array<string, string>} $record
   *   The hashes recorded when the file was last generated.
   * @param \Drupal\bundle_class_generator\Merge\MergePolicy $policy
   *   The policy.
   */
  public function retire(string $disk, array $record, MergePolicy $policy): Merged {
    $state = (string) MemberState::of(Members::hash($disk), $record['hash'], NULL);
    $decision = $this->decide($state, $policy);

    return new Merged($state, $decision === self::NONE ? NULL : $disk, [], $decision === self::FAIL ? ['(file) is ' . $state] : []);
  }

  /**
   * Merges 2 parsed versions of a file.
   *
   * @param string $state
   *   The state of the whole file.
   * @param \Drupal\bundle_class_generator\Merge\Members $new
   *   The new render.
   * @param \Drupal\bundle_class_generator\Merge\Members $old
   *   The file on disk.
   * @param array<string, string> $recorded
   *   The recorded member hashes.
   * @param \Drupal\bundle_class_generator\Merge\MergePolicy $policy
   *   The policy.
   */
  protected function mergeMembers(string $state, Members $new, Members $old, array $recorded, MergePolicy $policy): Merged {
    $render_hashes = $new->hashes();
    $disk_hashes = $old->hashes();
    $states = [];
    $failures = [];
    $choices = [];

    foreach (array_keys($render_hashes + $disk_hashes) as $key) {
      $key = (string) $key;
      $member_state = (string) MemberState::of($disk_hashes[$key] ?? NULL, $recorded[$key] ?? NULL, $render_hashes[$key] ?? NULL);
      $choices[$key] = $this->decide($member_state, $policy);

      if ($member_state !== MemberState::CURRENT) {
        $states[$key] = $member_state;
      }

      if ($choices[$key] === self::FAIL) {
        $failures[] = $key . ' is ' . $member_state;
        $choices[$key] = self::DISK;
      }
    }

    $choices = $this->keepUsedImports($choices, $old);
    $edits = [];
    $removed = FALSE;
    $imports = [];
    $interfaces = [];
    $body = [];

    foreach ($choices as $key => $choice) {
      $kind = explode(' ', $key, 2)[0];
      $in_render = isset($new->ranges[$key]);
      $text = $choice === self::DISK ? $old->text($key) : ($in_render ? $new->text($key) : '');

      if ($kind === 'import' && $choice !== self::NONE) {
        $imports[$key] = $text;
      }

      if ($kind === 'implements' && $choice !== self::NONE) {
        $interfaces[$key] = $text;
      }

      if ($kind === 'import' || $kind === 'implements') {
        continue;
      }

      if (!$in_render) {
        if ($choice === self::DISK) {
          $body[$key] = $text;
        }

        continue;
      }

      [$start, $end] = $new->ranges[$key];

      if ($choice === self::NONE) {
        $edits[] = [$start, $end + 1, ''];
        $removed = TRUE;
      }
      elseif ($choice === self::DISK) {
        $edits[] = [$start, $end, $text];
      }
    }

    $removed = $this->importEdits($new, $imports, $edits) || $removed;
    $this->implementsEdits($new, $interfaces, $edits);
    $this->bodyEdits($new, $body, $edits);
    usort($edits, static fn(array $a, array $b): int => $b[0] <=> $a[0]);
    $content = $new->code;

    foreach ($edits as [$start, $end, $text]) {
      $content = substr_replace($content, $text, $start, $end - $start);
    }

    if ($removed) {
      $content = (string) preg_replace("/\n{3,}/", "\n\n", $content);
    }

    return new Merged($state, $content, $states, $failures);
  }

  /**
   * Keeps a dropped disk import that a member kept from disk still names.
   *
   * @param array<string, string> $choices
   *   The version each member takes, keyed by member key.
   * @param \Drupal\bundle_class_generator\Merge\Members $old
   *   The file on disk.
   *
   * @return array<string, string>
   *   The choices, with those imports taken from disk.
   */
  protected function keepUsedImports(array $choices, Members $old): array {
    $kept = '';

    foreach ($choices as $key => $choice) {
      if ($choice === self::DISK && !str_starts_with($key, 'import ')) {
        $kept .= $old->text($key) . "\n";
      }
    }

    foreach ($choices as $key => $choice) {
      if ($choice !== self::NONE || !str_starts_with($key, 'import ') || !isset($old->ranges[$key])) {
        continue;
      }

      foreach (explode(', ', substr($key, strlen('import '))) as $import) {
        $name = (string) preg_replace('/^.* as |^.*\\\\/', '', $import);

        if (preg_match('/\b' . preg_quote($name, '/') . '\b/', $kept) === 1) {
          $choices[$key] = self::DISK;
        }
      }
    }

    return $choices;
  }

  /**
   * Adds the edit that rewrites the imports.
   *
   * @param \Drupal\bundle_class_generator\Merge\Members $new
   *   The new render.
   * @param array<string, string> $imports
   *   The import statements to keep, keyed by member key.
   * @param list<array{int, int, string}> $edits
   *   The edits, extended in place.
   *
   * @return bool
   *   Whether the edit leaves blank lines to collapse.
   */
  protected function importEdits(Members $new, array $imports, array &$edits): bool {
    $rendered = array_values(array_filter(array_keys($new->ranges), static fn(string $key): bool => str_starts_with($key, 'import ')));

    if (array_keys($imports) === $rendered) {
      return FALSE;
    }

    if (array_diff(array_keys($imports), $rendered) !== []) {
      uksort($imports, strcasecmp(...));
    }

    if ($rendered === []) {
      $edits[] = [$new->importsAt, $new->importsAt, "\n\n" . implode("\n", $imports)];

      return FALSE;
    }

    $start = $new->ranges[$rendered[0]][0];
    $end = $new->ranges[$rendered[array_key_last($rendered)]][1];
    $edits[] = [$start, $end, implode("\n", $imports)];

    return $imports === [];
  }

  /**
   * Adds the edit that rewrites the implemented interfaces.
   *
   * @param \Drupal\bundle_class_generator\Merge\Members $new
   *   The new render.
   * @param array<string, string> $interfaces
   *   The interface names to keep, keyed by member key.
   * @param list<array{int, int, string}> $edits
   *   The edits, extended in place.
   */
  protected function implementsEdits(Members $new, array $interfaces, array &$edits): void {
    $rendered = array_values(array_filter(array_keys($new->ranges), static fn(string $key): bool => str_starts_with($key, 'implements ')));

    if (array_keys($interfaces) === $rendered) {
      return;
    }

    $declaration_end = $new->ranges['declaration'][1];

    if ($rendered === []) {
      $edits[] = [$declaration_end, $declaration_end, ' implements ' . implode(', ', $interfaces)];

      return;
    }

    $first = $new->ranges[$rendered[0]][0];
    $prefix = substr($new->code, $declaration_end, $first - $declaration_end);
    $clause = $interfaces === [] ? '' : $prefix . implode($new->implementsSeparator, $interfaces);
    $edits[] = [$declaration_end, $new->implementsAt, $clause];
  }

  /**
   * Adds the edit that appends kept members the render does not have.
   *
   * @param \Drupal\bundle_class_generator\Merge\Members $new
   *   The new render.
   * @param array<string, string> $body
   *   The member texts, keyed by member key.
   * @param list<array{int, int, string}> $edits
   *   The edits, extended in place.
   */
  protected function bodyEdits(Members $new, array $body, array &$edits): void {
    $order = ['doc', 'attributes', 'declaration'];
    $inserts = [];

    // A header member goes before the next header member the render has, so
    // the docblock stays above the attributes.
    foreach (['doc', 'attributes'] as $index => $key) {
      if (isset($body[$key])) {
        $next = array_values(array_intersect(array_slice($order, $index + 1), array_keys($new->ranges)))[0];
        $at = $new->ranges[$next][0];
        $inserts[$at] = ($inserts[$at] ?? '') . $body[$key] . "\n";
        unset($body[$key]);
      }
    }

    foreach ($inserts as $at => $text) {
      $edits[] = [$at, $at, $text];
    }

    if ($body === []) {
      return;
    }

    $opening = str_ends_with(rtrim(substr($new->code, 0, $new->bodyEnd)), '{');
    $edits[] = [$new->bodyEnd, $new->bodyEnd, ($opening ? "\n" : '') . implode("\n\n", $body) . "\n\n"];
  }

  /**
   * Decides which version a state takes under a policy.
   *
   * @return string
   *   'render', 'disk', 'none' or 'fail'.
   */
  protected function decide(string $state, MergePolicy $policy): string {
    return match ($state) {
      MemberState::CUSTOM => self::DISK,
      MemberState::MISSING => $policy->missing === MergePolicy::RESTORE ? self::RENDER : self::NONE,
      MemberState::OBSOLETE => $policy->obsolete === MergePolicy::DELETE ? self::NONE : self::DISK,
      MemberState::MODIFIED, MemberState::CONFLICT => match ($policy->modified) {
        MergePolicy::KEEP => self::DISK,
        MergePolicy::OVERWRITE => self::RENDER,
        default => self::FAIL,
      },
      MemberState::OBSOLETE_MODIFIED => match ($policy->modified) {
        MergePolicy::KEEP => self::DISK,
        MergePolicy::OVERWRITE => self::NONE,
        default => self::FAIL,
      },
      default => self::RENDER,
    };
  }

}
