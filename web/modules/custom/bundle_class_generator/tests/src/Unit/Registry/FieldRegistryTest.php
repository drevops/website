<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Registry;

use Drupal\bundle_class_generator\Registry\Bundle;
use Drupal\bundle_class_generator\Registry\EntityTypeInfo;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\bundle_class_generator\Registry\FieldRegistry;
use Drupal\Core\Entity\EntityInterface;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the field registry.
 */
#[CoversClass(FieldRegistry::class)]
#[Group('bundle_class_generator')]
class FieldRegistryTest extends UnitTestCase {

  /**
   * Tests the entity types are keyed by ID and sorted.
   */
  public function testEntityTypes(): void {
    // Act.
    $registry = $this->registry();

    // Assert.
    $this->assertSame(['node', 'paragraph'], array_keys($registry->entityTypes()));
    $this->assertSame('Paragraph', $registry->entityType('paragraph')->namespace);
  }

  /**
   * Tests an entity type the registry does not cover.
   */
  public function testEntityTypeMissing(): void {
    // Prepare.
    $registry = $this->registry();

    // Assert.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The registry does not cover entity type media.');

    // Act.
    $registry->entityType('media');
  }

  /**
   * Tests the bundles of 1 entity type or of every entity type.
   *
   * @param string|null $entity_type_id
   *   The entity type ID, or NULL for every entity type.
   * @param list<string> $expected
   *   The expected bundle keys.
   */
  #[DataProvider('dataProviderBundles')]
  public function testBundles(?string $entity_type_id, array $expected): void {
    // Act.
    $bundles = $this->registry()->bundles($entity_type_id);

    // Assert.
    $this->assertSame($expected, array_map(static fn(Bundle $bundle): string => $bundle->key(), $bundles));
  }

  /**
   * Data provider for testBundles.
   */
  public static function dataProviderBundles(): \Iterator {
    yield 'every entity type' => [NULL, ['node.article', 'node.page', 'paragraph.banner']];
    yield 'node' => ['node', ['node.article', 'node.page']];
    yield 'paragraph' => ['paragraph', ['paragraph.banner']];
    yield 'unknown entity type' => ['media', []];
  }

  /**
   * Tests a single bundle lookup.
   */
  #[DataProvider('dataProviderBundle')]
  public function testBundle(string $entity_type_id, string $bundle, ?string $expected): void {
    // Act.
    $result = $this->registry()->bundle($entity_type_id, $bundle);

    // Assert.
    $this->assertSame($expected, $result?->label);
  }

  /**
   * Data provider for testBundle.
   */
  public static function dataProviderBundle(): \Iterator {
    yield 'existing bundle' => ['node', 'page', '[TEST] Page'];
    yield 'missing bundle' => ['node', 'event', NULL];
    yield 'missing entity type' => ['media', 'image', NULL];
  }

  /**
   * Tests the fields of 1 entity type or of every entity type.
   *
   * @param string|null $entity_type_id
   *   The entity type ID, or NULL for every entity type.
   * @param list<string> $expected
   *   The expected field keys.
   */
  #[DataProvider('dataProviderFields')]
  public function testFields(?string $entity_type_id, array $expected): void {
    // Act.
    $fields = $this->registry()->fields($entity_type_id);

    // Assert.
    $this->assertSame($expected, array_map(static fn(Field $field): string => $field->key(), $fields));
  }

  /**
   * Data provider for testFields.
   */
  public static function dataProviderFields(): \Iterator {
    yield 'every entity type' => [NULL, ['node.field_a', 'node.field_b', 'node.field_c', 'paragraph.field_d']];
    yield 'node' => ['node', ['node.field_a', 'node.field_b', 'node.field_c']];
    yield 'paragraph' => ['paragraph', ['paragraph.field_d']];
    yield 'unknown entity type' => ['media', []];
  }

  /**
   * Tests a single field lookup.
   */
  #[DataProvider('dataProviderField')]
  public function testField(string $entity_type_id, string $field_name, ?string $expected): void {
    // Act.
    $result = $this->registry()->field($entity_type_id, $field_name);

    // Assert.
    $this->assertSame($expected, $result?->key());
  }

  /**
   * Data provider for testField.
   */
  public static function dataProviderField(): \Iterator {
    yield 'existing field' => ['node', 'field_b', 'node.field_b'];
    yield 'missing field' => ['node', 'field_z', NULL];
    yield 'missing entity type' => ['media', 'field_a', NULL];
  }

  /**
   * Tests an empty registry lists nothing.
   */
  public function testEmpty(): void {
    // Act.
    $registry = new FieldRegistry([], [], []);

    // Assert.
    $this->assertSame([], $registry->entityTypes());
    $this->assertSame([], $registry->bundles());
    $this->assertSame([], $registry->fields());
    $this->assertSame([], $registry->groups());
  }

  /**
   * Tests fields group by bundle set in entity type, size and name order.
   *
   * @param list<array{string, string, list<string>}> $fields
   *   Entity type ID, field name and bundles of each field.
   * @param list<array{entity_type: string, bundles: list<string>, fields: list<string>}> $expected
   *   The expected groups.
   */
  #[DataProvider('dataProviderGroups')]
  public function testGroups(array $fields, array $expected): void {
    // Prepare.
    $entity_types = [$this->entityTypeInfo('paragraph'), $this->entityTypeInfo('node')];
    $field_objects = array_map(static fn(array $field): Field => new Field($field[0], $field[1], '[TEST] Field', 'string', 1, NULL, NULL, $field[2]), $fields);

    // Act.
    $groups = new FieldRegistry($entity_types, [], $field_objects)->groups();

    // Assert.
    $this->assertSame($expected, $groups);
  }

  /**
   * Data provider for testGroups.
   */
  public static function dataProviderGroups(): \Iterator {
    yield 'single field' => [
      [['node', 'field_a', ['page']]],
      [['entity_type' => 'node', 'bundles' => ['page'], 'fields' => ['field_a']]],
    ];

    yield 'shared bundle set' => [
      [['node', 'field_c', ['article', 'page']], ['node', 'field_a', ['article', 'page']]],
      [['entity_type' => 'node', 'bundles' => ['article', 'page'], 'fields' => ['field_a', 'field_c']]],
    ];

    yield 'entity type, then bundle count descending, then first field' => [
      [
        ['paragraph', 'field_e', ['banner']],
        ['node', 'field_f', ['event']],
        ['node', 'field_a', ['article', 'page']],
        ['node', 'field_b', ['article']],
        ['node', 'field_c', ['article', 'page']],
        ['node', 'field_d', ['article', 'event', 'page']],
      ],
      [
        ['entity_type' => 'node', 'bundles' => ['article', 'event', 'page'], 'fields' => ['field_d']],
        ['entity_type' => 'node', 'bundles' => ['article', 'page'], 'fields' => ['field_a', 'field_c']],
        ['entity_type' => 'node', 'bundles' => ['article'], 'fields' => ['field_b']],
        ['entity_type' => 'node', 'bundles' => ['event'], 'fields' => ['field_f']],
        ['entity_type' => 'paragraph', 'bundles' => ['banner'], 'fields' => ['field_e']],
      ],
    ];
  }

  /**
   * Builds a registry from unsorted input.
   */
  protected function registry(): FieldRegistry {
    $entity_types = [$this->entityTypeInfo('paragraph'), $this->entityTypeInfo('node')];
    $bundles = [
      new Bundle('paragraph', 'banner', '[TEST] Banner', ['field_d']),
      new Bundle('node', 'page', '[TEST] Page', ['field_a', 'field_b']),
      new Bundle('node', 'article', '[TEST] Article', ['field_a', 'field_c']),
    ];
    $fields = [
      new Field('paragraph', 'field_d', '[TEST] D', 'string', 1, NULL, NULL, ['banner']),
      new Field('node', 'field_c', '[TEST] C', 'string', 1, NULL, NULL, ['article']),
      new Field('node', 'field_a', '[TEST] A', 'string', 1, NULL, NULL, ['article', 'page']),
      new Field('node', 'field_b', '[TEST] B', 'string', 1, NULL, NULL, ['page']),
    ];

    return new FieldRegistry($entity_types, $bundles, $fields);
  }

  /**
   * Describes an entity type.
   */
  protected function entityTypeInfo(string $id): EntityTypeInfo {
    if ($id === 'node') {
      return new EntityTypeInfo('node', 'Node', Node::class, '[TEST] content item', '[TEST] content type', 'node.type', NodeInterface::class);
    }

    return new EntityTypeInfo($id, ucfirst($id), Node::class, '[TEST] ' . $id, '[TEST] type', $id . '.type', EntityInterface::class);
  }

}
