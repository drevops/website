<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_mixed\Hook;

use Drupal\bcg_fixture_mixed\Entity\Node\Note;

/**
 * Registers the bundle classes no attribute registers.
 */
final class EntityBundleInfoAlterHook {

  /**
   * The bundle classes, keyed by entity type ID.
   */
  public const array CLASSES = ['node' => [Note::class]];

}
