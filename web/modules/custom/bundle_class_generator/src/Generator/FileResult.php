<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Generator;

use Drupal\bundle_class_generator\Merge\MemberState;

/**
 * The outcome of rendering 1 file against what is on disk.
 */
final readonly class FileResult {

  /**
   * The file does not exist yet.
   */
  public const string CREATED = 'created';

  /**
   * The file exists with different content.
   */
  public const string UPDATED = 'updated';

  /**
   * The file exists with the same content, or stays absent.
   */
  public const string UNCHANGED = 'unchanged';

  /**
   * The file is a scaffold that already exists, so it is kept as it is.
   */
  public const string PRESERVED = 'preserved';

  /**
   * The file is recorded as generated but the plan no longer produces it.
   */
  public const string DELETED = 'deleted';

  /**
   * Constructs the result.
   *
   * @param string $module
   *   The module.
   * @param string $path
   *   The path relative to the module directory.
   * @param string $absolutePath
   *   The path on disk.
   * @param string $status
   *   One of the status constants.
   * @param string $old
   *   The content on disk, or an empty string.
   * @param string $new
   *   The content to write, or an empty string for a deleted file.
   * @param string $state
   *   The state of the file, one of the MemberState constants.
   * @param array<string, string> $members
   *   The state of every member that is not current, keyed by member key.
   * @param list<string> $failures
   *   The members the 'fail' policy stops on.
   * @param array{hash: string, members: array<string, string>}|null $record
   *   The hashes to record in the manifest, or NULL to record nothing.
   */
  public function __construct(
    public string $module,
    public string $path,
    public string $absolutePath,
    public string $status,
    public string $old,
    public string $new,
    public string $state = MemberState::CURRENT,
    public array $members = [],
    public array $failures = [],
    public ?array $record = NULL,
  ) {}

  /**
   * Checks whether applying the result changes the file on disk.
   */
  public function isChange(): bool {
    return in_array($this->status, [self::CREATED, self::UPDATED, self::DELETED], TRUE);
  }

}
