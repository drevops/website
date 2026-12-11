<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Merge;

/**
 * The outcome of merging 1 file.
 */
final readonly class Merged {

  /**
   * Constructs the outcome.
   *
   * @param string $state
   *   The state of the whole file, one of the MemberState constants.
   * @param string|null $content
   *   The content to keep on disk, or NULL when the file is to be absent.
   * @param array<string, string> $members
   *   The state of every member that is not current, keyed by member key.
   * @param list<string> $failures
   *   The members the 'fail' policy stops on.
   */
  public function __construct(
    public string $state,
    public ?string $content,
    public array $members = [],
    public array $failures = [],
  ) {}

}
