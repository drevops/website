<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Generator;

/**
 * The outcome of rendering 1 file against what is on disk.
 */
final class FileResult {

  /**
   * The file does not exist yet.
   */
  public const string CREATED = 'created';

  /**
   * The file exists with different content.
   */
  public const string UPDATED = 'updated';

  /**
   * The file exists with the same content.
   */
  public const string UNCHANGED = 'unchanged';

  /**
   * The file is a scaffold that already exists, so it is kept as it is.
   */
  public const string PRESERVED = 'preserved';

  /**
   * The file carries the generated marker but the plan no longer produces it.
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
   *   The rendered content, or an empty string for a deleted file.
   */
  public function __construct(
    public readonly string $module,
    public readonly string $path,
    public readonly string $absolutePath,
    public readonly string $status,
    public readonly string $old,
    public readonly string $new,
  ) {}

  /**
   * Checks whether applying the result changes the file on disk.
   */
  public function isChange(): bool {
    return in_array($this->status, [self::CREATED, self::UPDATED, self::DELETED], TRUE);
  }

}
