<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Merge;

/**
 * Names the state of a generated member or file.
 *
 * A state compares 3 versions: the code on disk, the hash the manifest
 * recorded when the code was last generated, and the new render.
 */
final class MemberState {

  /**
   * The disk and the new render agree.
   */
  public const string CURRENT = 'current';

  /**
   * Unedited since it was generated, but the new render differs.
   */
  public const string STALE = 'stale';

  /**
   * The new render adds it.
   */
  public const string NEW = 'new';

  /**
   * Edited since it was generated, or differs from a render with no record.
   */
  public const string MODIFIED = 'modified';

  /**
   * Edited since it was generated, and the new render changes it too.
   */
  public const string CONFLICT = 'conflict';

  /**
   * Added by hand: neither generated before nor produced now.
   */
  public const string CUSTOM = 'custom';

  /**
   * Generated before, deleted by hand, and produced again.
   */
  public const string MISSING = 'missing';

  /**
   * Generated before and unedited, but the plan no longer produces it.
   */
  public const string OBSOLETE = 'obsolete';

  /**
   * Generated before and edited, and the plan no longer produces it.
   */
  public const string OBSOLETE_MODIFIED = 'obsolete-modified';

  /**
   * Classifies 1 member or file.
   *
   * @param string|null $disk
   *   The hash on disk, or NULL when it is absent.
   * @param string|null $record
   *   The recorded hash, or NULL when nothing was recorded.
   * @param string|null $render
   *   The hash of the new render, or NULL when the plan no longer produces it.
   *
   * @return string|null
   *   The state, or NULL when the member exists nowhere.
   */
  public static function of(?string $disk, ?string $record, ?string $render): ?string {
    return match (TRUE) {
      $disk === NULL && $render === NULL => NULL,
      $disk === NULL => $record === NULL ? self::NEW : self::MISSING,
      $render === NULL && $record === NULL => self::CUSTOM,
      $render === NULL => $disk === $record ? self::OBSOLETE : self::OBSOLETE_MODIFIED,
      $disk === $render => self::CURRENT,
      $record === NULL => self::MODIFIED,
      $disk === $record => self::STALE,
      $render === $record => self::MODIFIED,
      default => self::CONFLICT,
    };
  }

  /**
   * Checks whether a state is an edit that the --modified policy governs.
   */
  public static function isEdit(string $state): bool {
    return in_array($state, [self::MODIFIED, self::CONFLICT, self::OBSOLETE_MODIFIED], TRUE);
  }

}
