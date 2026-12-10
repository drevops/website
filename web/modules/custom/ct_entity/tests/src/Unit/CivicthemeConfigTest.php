<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\ct_entity\Hook\EntityBundleInfoAlterHook;
use Drupal\Tests\ct_entity\FieldInterfaceDocblock;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the CivicTheme bundle classes against the config CivicTheme ships.
 *
 * The classes describe CivicTheme as shipped, so they are checked against the
 * theme's own config/install rather than against any one site's config.
 */
#[CoversNothing]
#[Group('ct_entity')]
class CivicthemeConfigTest extends UnitTestCase {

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
   * Tests that every CivicTheme bundle has exactly 1 class.
   */
  #[DataProvider('dataProviderEveryCivicthemeBundleHasClass')]
  public function testEveryCivicthemeBundleHasClass(string $entity_type_id): void {
    $files = glob($this->civicthemeConfigDirectory() . '/' . self::BUNDLE_CONFIG_PREFIXES[$entity_type_id] . '.*.yml') ?: [];
    $expected = array_map(static fn(string $file): string => substr(basename($file, '.yml'), strlen(self::BUNDLE_CONFIG_PREFIXES[$entity_type_id]) + 1), $files);
    $actual = array_map(static fn(string $class): string => $class::BUNDLE, EntityBundleInfoAlterHook::CLASSES[$entity_type_id]);
    sort($expected);
    sort($actual);

    $this->assertNotEmpty($expected);
    $this->assertSame($expected, $actual);
  }

  /**
   * Data provider for testEveryCivicthemeBundleHasClass.
   */
  public static function dataProviderEveryCivicthemeBundleHasClass(): \Iterator {
    foreach (array_keys(self::BUNDLE_CONFIG_PREFIXES) as $entity_type_id) {
      yield $entity_type_id => [$entity_type_id];
    }
  }

  /**
   * Tests that each implemented field interface matches a shipped field.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param class-string<\Drupal\ct_entity\Entity\Node\AbstractNode|\Drupal\ct_entity\Entity\Media\AbstractMedia|\Drupal\ct_entity\Entity\Paragraph\AbstractParagraph|\Drupal\ct_entity\Entity\BlockContent\AbstractBlockContent> $class
   *   The CivicTheme bundle class.
   */
  #[DataProvider('dataProviderFieldInterfacesMatchFields')]
  public function testFieldInterfacesMatchFields(string $entity_type_id, string $class): void {
    $reflection = new \ReflectionClass($class);

    foreach (glob(dirname((string) $reflection->getFileName()) . '/*FieldInterface.php') ?: [] as $file) {
      $interface = $reflection->getNamespaceName() . '\\' . basename($file, '.php');
      $this->assertTrue(interface_exists($interface), sprintf('%s must declare %s.', $file, $interface));
      $field_name = FieldInterfaceDocblock::fieldName($interface);
      $has_field = is_file($this->civicthemeConfigDirectory() . '/field.field.' . $entity_type_id . '.' . $class::BUNDLE . '.' . $field_name . '.yml');

      $this->assertSame($has_field, $reflection->implementsInterface($interface), sprintf('%s %s %s, which CivicTheme %s.', $class, $has_field ? 'must implement' : 'must not implement', $interface, $has_field ? 'ships on the bundle' : 'does not ship on the bundle'));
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
   * Gets the directory holding the config CivicTheme installs.
   */
  protected function civicthemeConfigDirectory(): string {
    $directory = $this->root . '/themes/contrib/civictheme/config/install';
    $this->assertDirectoryExists($directory);

    return $directory;
  }

}
