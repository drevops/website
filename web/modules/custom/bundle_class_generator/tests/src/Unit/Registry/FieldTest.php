<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Registry;

use Drupal\bundle_class_generator\Registry\Bundle;
use Drupal\bundle_class_generator\Registry\EntityTypeInfo;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the field, bundle and entity type descriptions.
 */
#[CoversClass(Field::class)]
#[CoversClass(Bundle::class)]
#[CoversClass(EntityTypeInfo::class)]
#[Group('bundle_class_generator')]
class FieldTest extends UnitTestCase {

  /**
   * Tests the field key.
   */
  #[DataProvider('dataProviderFieldKey')]
  public function testFieldKey(string $entity_type, string $name, string $expected): void {
    // Act.
    $field = new Field($entity_type, $name, '[TEST] Label', 'string', 1, NULL, NULL, ['page']);

    // Assert.
    $this->assertSame($expected, $field->key());
    $this->assertSame('[TEST] Label', $field->label);
    $this->assertSame(['page'], $field->bundles);
  }

  /**
   * Data provider for testFieldKey.
   */
  public static function dataProviderFieldKey(): \Iterator {
    yield 'node field' => ['node', 'field_title', 'node.field_title'];
    yield 'paragraph field' => ['paragraph', 'field_c_p_body', 'paragraph.field_c_p_body'];
  }

  /**
   * Tests the bundle key.
   */
  #[DataProvider('dataProviderBundleKey')]
  public function testBundleKey(string $entity_type, string $name, string $expected): void {
    // Act.
    $bundle = new Bundle($entity_type, $name, '[TEST] Page', ['field_a']);

    // Assert.
    $this->assertSame($expected, $bundle->key());
    $this->assertSame(['field_a'], $bundle->fields);
  }

  /**
   * Data provider for testBundleKey.
   */
  public static function dataProviderBundleKey(): \Iterator {
    yield 'node bundle' => ['node', 'page', 'node.page'];
    yield 'taxonomy bundle' => ['taxonomy_term', 'topics', 'taxonomy_term.topics'];
  }

  /**
   * Tests the entity type description keeps its values.
   */
  public function testEntityTypeInfo(): void {
    // Act.
    $info = new EntityTypeInfo('node', 'Node', Node::class, '[TEST] content item', '[TEST] content type', 'node.type', NodeInterface::class);

    // Assert.
    $this->assertSame('node', $info->id);
    $this->assertSame('Node', $info->namespace);
    $this->assertSame(Node::class, $info->coreClass);
    $this->assertSame('[TEST] content item', $info->label);
    $this->assertSame('[TEST] content type', $info->bundleLabel);
    $this->assertSame('node.type', $info->bundleConfigPrefix);
    $this->assertSame(NodeInterface::class, $info->coreInterface);
  }

}
