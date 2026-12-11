<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Registry;

use Drupal\bundle_class_generator\Registry\Bundle;
use Drupal\bundle_class_generator\Registry\EntityTypeInfo;
use Drupal\bundle_class_generator\Registry\EntityTypeResolverInterface;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\bundle_class_generator\Registry\SiteFieldSource;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests reading bundles and fields from the active site.
 */
#[CoversClass(SiteFieldSource::class)]
#[Group('bundle_class_generator')]
class SiteFieldSourceTest extends UnitTestCase {

  /**
   * Tests the bundles and configurable fields read from the site.
   */
  public function testRead(): void {
    // Prepare.
    $storages = [
      'node' => [
        'title' => $this->storage('string', 1, NULL, TRUE),
        'field_title' => $this->storage('string', 1, NULL),
        'field_tags' => $this->storage('entity_reference', -1, 'taxonomy_term'),
        'field_owner' => $this->storage('entity_reference', 1, 'missing'),
        'field_weight' => $this->storage('integer', 1, 42),
      ],
      'taxonomy_term' => [
        'field_colour' => $this->storage('string', 1, NULL),
      ],
    ];
    $definitions = [
      'node' => [
        'page' => [
          'title' => $this->definition($storages['node']['title'], '[TEST] Title'),
          'field_title' => $this->definition($storages['node']['field_title'], '[TEST] Page title'),
          'field_tags' => $this->definition($storages['node']['field_tags'], '[TEST] Tags'),
          'field_weight' => $this->definition($storages['node']['field_weight'], '[TEST] Weight'),
        ],
        'article' => [
          'field_title' => $this->definition($storages['node']['field_title'], '[TEST] Article title'),
          'field_owner' => $this->definition($storages['node']['field_owner'], '[TEST] Owner'),
        ],
      ],
      'taxonomy_term' => [
        '42' => [
          'field_colour' => $this->definition($storages['taxonomy_term']['field_colour'], '[TEST] Colour'),
        ],
      ],
    ];

    $bundle_info = $this->createMock(EntityTypeBundleInfoInterface::class);
    $bundle_info->method('getBundleInfo')->willReturnMap([
      ['node', ['page' => ['label' => '[TEST] Page'], 'article' => []]],
      ['taxonomy_term', [42 => ['label' => '[TEST] Numbered']]],
    ]);

    $field_manager = $this->createMock(EntityFieldManagerInterface::class);
    $field_manager->method('getFieldStorageDefinitions')->willReturnCallback(static fn(string $entity_type_id): array => $storages[$entity_type_id]);
    $field_manager->method('getFieldDefinitions')->willReturnCallback(static fn(string $entity_type_id, string $bundle): array => $definitions[$entity_type_id][$bundle]);

    $resolver = $this->createMock(EntityTypeResolverInterface::class);
    $resolver->method('entityType')->willReturnMap([
      ['node', new EntityTypeInfo('node', 'Node', Node::class, '[TEST] content item', '[TEST] content type', 'node.type', NodeInterface::class)],
      ['taxonomy_term', new EntityTypeInfo('taxonomy_term', 'TaxonomyTerm', Term::class, '[TEST] term', '[TEST] vocabulary', 'taxonomy.vocabulary', TermInterface::class)],
    ]);
    $resolver->method('targetInterface')->willReturnCallback(static fn(string $entity_type_id): ?string => $entity_type_id === 'taxonomy_term' ? TermInterface::class : NULL);

    $source = new SiteFieldSource($bundle_info, $field_manager, $resolver);

    // Act.
    $registry = $source->read(['taxonomy_term', 'node']);

    // Assert.
    $this->assertSame(['node', 'taxonomy_term'], array_keys($registry->entityTypes()));
    $this->assertEquals([
      new Bundle('node', 'article', 'article', ['field_owner', 'field_title']),
      new Bundle('node', 'page', '[TEST] Page', ['field_tags', 'field_title', 'field_weight']),
      new Bundle('taxonomy_term', '42', '[TEST] Numbered', ['field_colour']),
    ], $registry->bundles());
    $this->assertEquals([
      new Field('node', 'field_owner', '[TEST] Owner', 'entity_reference', 1, 'missing', NULL, ['article']),
      new Field('node', 'field_tags', '[TEST] Tags', 'entity_reference', -1, 'taxonomy_term', TermInterface::class, ['page']),
      new Field('node', 'field_title', '[TEST] Article title', 'string', 1, NULL, NULL, ['article', 'page']),
      new Field('node', 'field_weight', '[TEST] Weight', 'integer', 1, NULL, NULL, ['page']),
      new Field('taxonomy_term', 'field_colour', '[TEST] Colour', 'string', 1, NULL, NULL, ['42']),
    ], $registry->fields());
  }

  /**
   * Creates a field storage definition.
   */
  protected function storage(string $type, int $cardinality, mixed $target_type, bool $base = FALSE): FieldStorageDefinitionInterface {
    $storage = $this->createMock(FieldStorageDefinitionInterface::class);
    $storage->method('isBaseField')->willReturn($base);
    $storage->method('getType')->willReturn($type);
    $storage->method('getCardinality')->willReturn($cardinality);
    $storage->method('getSetting')->willReturnMap([['target_type', $target_type]]);

    return $storage;
  }

  /**
   * Creates a field definition on 1 bundle.
   */
  protected function definition(FieldStorageDefinitionInterface $storage, string $label): FieldDefinitionInterface {
    $definition = $this->createMock(FieldDefinitionInterface::class);
    $definition->method('getFieldStorageDefinition')->willReturn($storage);
    $definition->method('getLabel')->willReturn($label);

    return $definition;
  }

}
