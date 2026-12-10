<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit\Entity;

use Drupal\do_base\Hook\EntityBundleInfoAlterHook;
use Drupal\do_package\Entity\Media\Package;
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
    $classes = EntityBundleInfoAlterHook::CLASSES[$entity_type_id];

    if ($entity_type_id === 'media') {
      $classes[] = Package::class;
    }

    $expected = $this->loadBundleNames(self::BUNDLE_CONFIG_PREFIXES[$entity_type_id]);
    $actual = array_map(static fn(string $class): string => $class::BUNDLE, $classes);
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
   * @param class-string<\Drupal\do_base\Entity\Node\AbstractNode|\Drupal\do_base\Entity\Media\AbstractMedia|\Drupal\do_base\Entity\Paragraph\AbstractParagraph|\Drupal\do_base\Entity\BlockContent\AbstractBlockContent> $class
   *   The bundle class.
   */
  #[DataProvider('dataProviderFieldInterfacesMatchFields')]
  public function testFieldInterfacesMatchFields(string $entity_type_id, string $class): void {
    $reflection = new \ReflectionClass($class);
    $directory = dirname((string) $reflection->getFileName());

    foreach (glob($directory . '/*FieldInterface.php') ?: [] as $file) {
      $interface = $reflection->getNamespaceName() . '\\' . basename($file, '.php');
      $this->assertTrue(interface_exists($interface), sprintf('%s must declare %s.', $file, $interface));
      $field_name = $this->interfaceFieldName($interface);
      $has_field = is_file(dirname($this->root) . '/config/default/field.field.' . $entity_type_id . '.' . $class::BUNDLE . '.' . $field_name . '.yml');

      $this->assertSame($has_field, $reflection->implementsInterface($interface), sprintf('%s %s %s, which its bundle %s.', $class, $has_field ? 'must implement' : 'must not implement', $interface, $has_field ? 'carries' : 'lacks'));
    }
  }

  /**
   * Data provider for testFieldInterfacesMatchFields.
   */
  public static function dataProviderFieldInterfacesMatchFields(): \Iterator {
    foreach (EntityBundleInfoAlterHook::CLASSES as $entity_type_id => $classes) {
      foreach ($classes as $class) {
        yield $class => [$entity_type_id, $class];
      }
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
