<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit\Entity;

use Drupal\Tests\do_base\Traits\BundleClassDiscoveryTrait;
use Drupal\Tests\do_base\Traits\ExportedConfigTrait;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that the bundle classes stay in step with the exported bundles.
 *
 * A new bundle without a class, or a field added to a bundle without its
 * interface, would otherwise go unnoticed until code relying on the interface
 * silently skips that bundle.
 */
#[CoversNothing]
#[Group('do_base')]
class BundleClassConfigTest extends UnitTestCase {

  use BundleClassDiscoveryTrait;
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
   * Tests that every exported bundle has exactly 1 bundle class.
   */
  #[DataProvider('dataProviderEveryBundleHasClass')]
  public function testEveryBundleHasClass(string $entity_type_id): void {
    $discovered = array_filter(static::discoverBundleClasses(), static fn(array $info): bool => $info['entity_type'] === $entity_type_id);

    $expected = $this->loadBundleNames(self::BUNDLE_CONFIG_PREFIXES[$entity_type_id]);
    $actual = array_column($discovered, 'bundle');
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
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string $bundle
   *   The bundle the class represents.
   * @param class-string $class
   *   The bundle class.
   */
  #[DataProvider('dataProviderFieldInterfacesMatchFields')]
  public function testFieldInterfacesMatchFields(string $entity_type_id, string $bundle, string $class): void {
    $reflection = new \ReflectionClass($class);
    $base = $reflection;

    // Field interfaces live next to the abstract base of the entity type, which
    // can sit in another module than the bundle class.
    while (!$base->isAbstract() && $base->getParentClass() instanceof \ReflectionClass) {
      $base = $base->getParentClass();
    }

    foreach (glob(dirname((string) $base->getFileName()) . '/*FieldInterface.php') ?: [] as $file) {
      $interface = $base->getNamespaceName() . '\\' . basename($file, '.php');
      $this->assertTrue(interface_exists($interface), sprintf('%s must declare %s.', $file, $interface));
      $field_name = $this->interfaceFieldName($interface);
      $has_field = is_file(dirname($this->root) . '/config/default/field.field.' . $entity_type_id . '.' . $bundle . '.' . $field_name . '.yml');

      $this->assertSame($has_field, $reflection->implementsInterface($interface), sprintf('%s %s %s, which its bundle %s.', $class, $has_field ? 'must implement' : 'must not implement', $interface, $has_field ? 'carries' : 'lacks'));
    }
  }

  /**
   * Data provider for testFieldInterfacesMatchFields.
   */
  public static function dataProviderFieldInterfacesMatchFields(): \Iterator {
    foreach (static::discoverBundleClasses() as $class => $info) {
      yield $class => [$info['entity_type'], $info['bundle'], $class];
    }
  }

  /**
   * Reads the field a field interface describes from its docblock.
   *
   * @param class-string $interface
   *   The field interface.
   */
  protected function interfaceFieldName(string $interface): string {
    $doc = (string) new \ReflectionClass($interface)->getDocComment();
    $this->assertMatchesRegularExpression("/ with '(field_[a-z_]+)'\\./", $doc, sprintf('%s must name its field in its docblock.', $interface));
    preg_match("/ with '(field_[a-z_]+)'\\./", $doc, $matches);

    return $matches[1] ?? '';
  }

}
