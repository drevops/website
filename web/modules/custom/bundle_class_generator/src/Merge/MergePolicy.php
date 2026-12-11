<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Merge;

/**
 * Decides what regeneration does with generated code that was changed.
 */
final readonly class MergePolicy {

  /**
   * Keeps the code on disk.
   */
  public const string KEEP = 'keep';

  /**
   * Replaces the code on disk with the new render.
   */
  public const string OVERWRITE = 'overwrite';

  /**
   * Stops before anything is written.
   */
  public const string FAIL = 'fail';

  /**
   * Renders a deleted member or file again.
   */
  public const string RESTORE = 'restore';

  /**
   * Leaves a deleted member or file deleted.
   */
  public const string KEEP_DELETED = 'keep-deleted';

  /**
   * Deletes code the plan no longer produces.
   */
  public const string DELETE = 'delete';

  /**
   * Constructs the policy.
   *
   * @param string $modified
   *   For an edited generated member: 'keep', 'overwrite' or 'fail'.
   * @param string $missing
   *   For a deleted generated member or file: 'restore' or 'keep-deleted'.
   * @param string $obsolete
   *   For an unedited member or file the plan no longer produces: 'delete' or
   *   'keep'.
   *
   * @throws \InvalidArgumentException
   *   When a value is not one of the allowed ones.
   */
  public function __construct(
    public string $modified = self::KEEP,
    public string $missing = self::RESTORE,
    public string $obsolete = self::DELETE,
  ) {
    $allowed = [
      'modified' => [self::KEEP, self::OVERWRITE, self::FAIL],
      'missing' => [self::RESTORE, self::KEEP_DELETED],
      'obsolete' => [self::DELETE, self::KEEP],
    ];

    foreach ($allowed as $option => $values) {
      if (!in_array($this->{$option}, $values, TRUE)) {
        throw new \InvalidArgumentException(sprintf('--%s is "%s". Use %s.', $option, $this->{$option}, implode(', ', $values)));
      }
    }
  }

}
