<?php

declare(strict_types=1);

namespace Drupal\Tests\do_entity\Unit;

use Drupal\Tests\ct_entity\BundleFields;
use Drupal\Tests\do_base\Traits\ExportedConfigTrait;
use Drupal\Tests\do_entity\Traits\BundleClassMapTrait;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that the effective bundle classes match the site's exported config.
 *
 * A new bundle without a class, or a field added to a bundle without the
 * trait other bundles read it through, would otherwise go unnoticed until code
 * checking that trait's interface silently skips the bundle.
 */
#[CoversNothing]
#[Group('do_entity')]
class BundleClassConfigTest extends UnitTestCase {

  use BundleClassMapTrait;
  use ExportedConfigTrait;

  /**
   * Config prefixes of the bundle definitions, keyed by entity type ID.
   */
  protected const array BUNDLE_CONFIG_PREFIXES = [
    'block_content' => 'block_content.type',
    'media' => 'media.type',
    'node' => 'node.type',
    'paragraph' => 'paragraphs.paragraphs_type',
  ];

  /**
   * Tests that every exported bundle resolves to exactly 1 class.
   */
  #[DataProvider('dataProviderEveryBundleHasClass')]
  public function testEveryBundleHasClass(string $entity_type_id): void {
    $expected = $this->loadBundleNames(self::BUNDLE_CONFIG_PREFIXES[$entity_type_id]);
    $actual = array_keys(static::bundleClassMap()[$entity_type_id] ?? []);
    sort($expected);
    sort($actual);

    $this->assertSame($expected, $actual);
  }

  /**
   * Data provider for testEveryBundleHasClass.
   */
  public static function dataProviderEveryBundleHasClass(): \Iterator {
    foreach (array_keys(self::BUNDLE_CONFIG_PREFIXES) as $entity_type_id) {
      yield $entity_type_id => [$entity_type_id];
    }
  }

  /**
   * Tests that a bundle class reads the fields its bundle carries.
   *
   * A field that any class reads through a shared trait must be read by
   * every bundle carrying it, so code checking the trait's interface sees
   * that bundle. Site code must match the site config exactly. CivicTheme
   * code may read a field the site removed, because getters read a missing
   * field as empty.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string $bundle
   *   The bundle.
   * @param class-string $class
   *   The effective bundle class.
   */
  #[DataProvider('dataProviderClassReadsFields')]
  public function testClassReadsFields(string $entity_type_id, string $bundle, string $class): void {
    $prefix = dirname($this->root) . '/config/default/field.field.' . $entity_type_id . '.' . $bundle . '.';
    $fields = array_map(static fn(string $file): string => substr($file, strlen($prefix), -4), glob($prefix . '*.yml') ?: []);
    $reads = BundleFields::fromTraits($class) + BundleFields::fromMethods($class);
    $shared = [];

    foreach (static::bundleClassMap()[$entity_type_id] as $other) {
      $shared += BundleFields::fromTraits($other);
    }

    $violations = [];

    foreach ($fields as $field_name) {
      if (isset($shared[$field_name]) && !isset($reads[$field_name])) {
        $violations[] = sprintf('%s must use %s, because %s.%s carries %s.', $class, $shared[$field_name], $entity_type_id, $bundle, $field_name);
      }
    }

    foreach ($reads as $field_name => $source) {
      if (!in_array($field_name, $fields, TRUE) && str_starts_with($source, 'Drupal\\do_entity\\')) {
        $violations[] = sprintf('%s reads %s, which %s.%s lacks.', $source, $field_name, $entity_type_id, $bundle);
      }
    }

    $this->assertSame([], $violations);
  }

  /**
   * Data provider for testClassReadsFields.
   */
  public static function dataProviderClassReadsFields(): \Iterator {
    foreach (static::bundleClassMap() as $entity_type_id => $classes) {
      foreach ($classes as $bundle => $class) {
        yield $entity_type_id . '.' . $bundle => [$entity_type_id, $bundle, $class];
      }
    }
  }

}
