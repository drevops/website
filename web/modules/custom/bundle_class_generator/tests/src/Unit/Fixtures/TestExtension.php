<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Fixtures;

use Drupal\Core\Extension\Extension;

/**
 * An extension that declares the dependency list the module list sets.
 */
final class TestExtension extends Extension {

  /**
   * Every module the module depends on, directly or not, keyed by name.
   *
   * @var array<string, mixed>
   */
  public array $requires = [];

}
