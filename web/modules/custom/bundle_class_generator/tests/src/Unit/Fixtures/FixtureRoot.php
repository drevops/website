<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Fixtures;

use Composer\Autoload\ClassLoader;

/**
 * Locates and autoloads the fixture Drupal root.
 *
 * The root holds a stand-in core under 'core/' and 5 modules under
 * 'modules/custom/': a generated upstream layer, a generated site layer that
 * overrides it, a hand-written legacy module, a generated concept with an ID
 * getter, and a generated concept interface without its trait. The modules
 * have no info file, so Drupal never discovers them as extensions.
 */
final class FixtureRoot {

  /**
   * The fixture modules.
   */
  public const array MODULES = ['bcg_fixture_upstream', 'bcg_fixture_site', 'bcg_fixture_legacy', 'bcg_fixture_ids', 'bcg_fixture_orphan'];

  /**
   * The loader of the fixture classes, once registered.
   */
  protected static ?ClassLoader $loader = NULL;

  /**
   * Gets the path of the fixture Drupal root.
   */
  public static function path(): string {
    return __DIR__ . '/root';
  }

  /**
   * Gets the directory of a fixture module.
   */
  public static function modulePath(string $module): string {
    return self::path() . '/modules/custom/' . $module;
  }

  /**
   * Registers the PSR-4 namespaces of the fixture core and modules.
   */
  public static function register(): void {
    if (self::$loader instanceof ClassLoader) {
      return;
    }

    self::$loader = new ClassLoader();
    self::$loader->addPsr4('BcgCore\\', self::path() . '/core/lib/BcgCore');

    foreach (self::MODULES as $module) {
      self::$loader->addPsr4('Drupal\\' . $module . '\\', self::modulePath($module) . '/src');
    }

    self::$loader->register();
  }

}
