<?php

declare(strict_types=1);

namespace Drupal\Tests\do_entity\Unit;

use Drupal\Tests\ct_entity\FieldInterfaceDocblock;
use Drupal\Tests\do_base\Traits\ExportedConfigTrait;
use Drupal\Tests\do_entity\Traits\BundleClassMapTrait;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that the effective bundle classes match the site's exported config.
 *
 * A new bundle without a class, or a field added to a bundle without its
 * interface, would otherwise go unnoticed until code relying on the interface
 * silently skips that bundle.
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
   * Sub-namespaces of the entity layers, keyed by entity type ID.
   */
  protected const array SUBNAMESPACES = [
    'block_content' => 'BlockContent',
    'media' => 'Media',
    'node' => 'Node',
    'paragraph' => 'Paragraph',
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
   * Tests that a bundle class implements the interface of each of its fields.
   *
   * A site field interface must match the site config exactly. A CivicTheme
   * field interface may outlive a field the site removed, because getters
   * read a missing field as empty.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string $bundle
   *   The bundle.
   * @param class-string $class
   *   The effective bundle class.
   */
  #[DataProvider('dataProviderFieldInterfacesMatchFields')]
  public function testFieldInterfacesMatchFields(string $entity_type_id, string $bundle, string $class): void {
    $reflection = new \ReflectionClass($class);
    $subnamespace = self::SUBNAMESPACES[$entity_type_id];

    foreach (['ct_entity', 'do_entity'] as $module) {
      $directory = dirname($this->root) . '/web/modules/custom/' . $module . '/src/Entity/' . $subnamespace;

      foreach (glob($directory . '/*FieldInterface.php') ?: [] as $file) {
        $interface = 'Drupal\\' . $module . '\\Entity\\' . $subnamespace . '\\' . basename($file, '.php');
        $this->assertTrue(interface_exists($interface), sprintf('%s must declare %s.', $file, $interface));
        $field_name = FieldInterfaceDocblock::fieldName($interface);
        $has_field = is_file(dirname($this->root) . '/config/default/field.field.' . $entity_type_id . '.' . $bundle . '.' . $field_name . '.yml');
        $implements = $reflection->implementsInterface($interface);

        if ($has_field) {
          $this->assertTrue($implements, sprintf('%s must implement %s, because %s.%s carries %s.', $class, $interface, $entity_type_id, $bundle, $field_name));
        }
        elseif ($module === 'do_entity') {
          $this->assertFalse($implements, sprintf('%s must not implement %s, because %s.%s lacks %s.', $class, $interface, $entity_type_id, $bundle, $field_name));
        }
      }
    }
  }

  /**
   * Data provider for testFieldInterfacesMatchFields.
   */
  public static function dataProviderFieldInterfacesMatchFields(): \Iterator {
    foreach (static::bundleClassMap() as $entity_type_id => $classes) {
      foreach ($classes as $bundle => $class) {
        yield $entity_type_id . '.' . $bundle => [$entity_type_id, $bundle, $class];
      }
    }
  }

}
