<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Accessor;

use Drupal\bundle_class_generator\Accessor\AccessorKinds;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\Core\Entity\EntityInterface;
use Drupal\file\FileInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests mapping field storage to accessor kinds.
 */
#[CoversClass(AccessorKinds::class)]
#[Group('bundle_class_generator')]
class AccessorKindsTest extends UnitTestCase {

  /**
   * Tests the kind of a field.
   *
   * @param string $type
   *   The field storage type.
   * @param int $cardinality
   *   The storage cardinality.
   * @param class-string|null $target_interface
   *   The reference target interface.
   * @param string $expected
   *   The expected kind.
   */
  #[DataProvider('dataProviderKind')]
  public function testKind(string $type, int $cardinality, ?string $target_interface, string $expected): void {
    // Prepare.
    $field = $this->field($type, $cardinality, $target_interface === NULL ? NULL : 'node', $target_interface);

    // Act.
    $kind = AccessorKinds::kind($field);

    // Assert.
    $this->assertSame($expected, $kind);
    $this->assertContains($kind, AccessorKinds::KINDS);
  }

  /**
   * Data provider for testKind.
   */
  public static function dataProviderKind(): \Iterator {
    yield 'boolean' => ['boolean', 1, NULL, 'bool'];
    yield 'integer' => ['integer', 1, NULL, 'int'];
    yield 'list integer' => ['list_integer', 1, NULL, 'int'];
    yield 'string' => ['string', 1, NULL, 'string'];
    yield 'string long' => ['string_long', 1, NULL, 'string'];
    yield 'list string' => ['list_string', 1, NULL, 'string'];
    yield 'email' => ['email', 1, NULL, 'string'];
    yield 'telephone' => ['telephone', 1, NULL, 'string'];
    yield 'multi-value string' => ['string', -1, NULL, 'strings'];
    yield 'multi-value string long' => ['string_long', 2, NULL, 'strings'];
    yield 'multi-value list string' => ['list_string', -1, NULL, 'strings'];
    yield 'multi-value email' => ['email', -1, NULL, 'strings'];
    yield 'multi-value telephone' => ['telephone', 3, NULL, 'strings'];
    yield 'text' => ['text', 1, NULL, 'text'];
    yield 'text long' => ['text_long', 1, NULL, 'text'];
    yield 'text with summary' => ['text_with_summary', 1, NULL, 'text'];
    yield 'link' => ['link', 1, NULL, 'link'];
    yield 'multi-value link' => ['link', -1, NULL, 'links'];
    yield 'datetime' => ['datetime', 1, NULL, 'date'];
    yield 'daterange' => ['daterange', 1, NULL, 'daterange'];
    yield 'image' => ['image', 1, NULL, 'image'];
    yield 'multi-value image' => ['image', -1, FileInterface::class, 'entities'];
    yield 'entity reference' => ['entity_reference', 1, EntityInterface::class, 'entity'];
    yield 'entity reference revisions' => ['entity_reference_revisions', 1, EntityInterface::class, 'entity'];
    yield 'file' => ['file', 1, FileInterface::class, 'entity'];
    yield 'webform' => ['webform', 1, EntityInterface::class, 'entity'];
    yield 'multi-value entity reference' => ['entity_reference', -1, EntityInterface::class, 'entities'];
    yield 'multi-value entity reference revisions' => ['entity_reference_revisions', -1, EntityInterface::class, 'entities'];
    yield 'multi-value file' => ['file', 2, FileInterface::class, 'entities'];
    yield 'multi-value webform' => ['webform', -1, EntityInterface::class, 'entities'];
  }

  /**
   * Tests fields no kind handles.
   */
  #[DataProvider('dataProviderKindUnsupported')]
  public function testKindUnsupported(string $type, int $cardinality, ?string $target_type, string $message): void {
    // Prepare.
    $field = $this->field($type, $cardinality, $target_type, NULL);

    // Assert.
    $this->expectException(\DomainException::class);
    $this->expectExceptionMessage($message);

    // Act.
    AccessorKinds::kind($field);
  }

  /**
   * Data provider for testKindUnsupported.
   */
  public static function dataProviderKindUnsupported(): \Iterator {
    yield 'unknown type' => ['decimal', 1, NULL, 'Field type decimal has no accessor kind.'];
    yield 'entity reference without interface' => ['entity_reference', 1, 'missing', 'Target type missing has no entity interface.'];
    yield 'entity reference without target type' => ['entity_reference', 1, NULL, 'Target type  has no entity interface.'];
    yield 'multi-value file without interface' => ['file', -1, 'file', 'Target type file has no entity interface.'];
    yield 'multi-value image without interface' => ['image', -1, 'file', 'Target type file has no entity interface.'];
    yield 'multi-value boolean' => ['boolean', -1, NULL, 'Multi-value boolean fields have no accessor kind.'];
    yield 'multi-value integer' => ['integer', 2, NULL, 'Multi-value integer fields have no accessor kind.'];
    yield 'multi-value list integer' => ['list_integer', -1, NULL, 'Multi-value list_integer fields have no accessor kind.'];
    yield 'multi-value text' => ['text', -1, NULL, 'Multi-value text fields have no accessor kind.'];
    yield 'multi-value text long' => ['text_long', -1, NULL, 'Multi-value text_long fields have no accessor kind.'];
    yield 'multi-value text with summary' => ['text_with_summary', -1, NULL, 'Multi-value text_with_summary fields have no accessor kind.'];
    yield 'multi-value datetime' => ['datetime', -1, NULL, 'Multi-value datetime fields have no accessor kind.'];
    yield 'multi-value daterange' => ['daterange', -1, NULL, 'Multi-value daterange fields have no accessor kind.'];
  }

  /**
   * Creates a field description.
   *
   * @param string $type
   *   The field storage type.
   * @param int $cardinality
   *   The storage cardinality.
   * @param string|null $target_type
   *   The reference target entity type.
   * @param class-string|null $target_interface
   *   The reference target interface.
   */
  protected function field(string $type, int $cardinality, ?string $target_type, ?string $target_interface): Field {
    return new Field('node', 'field_test', '[TEST] Field', $type, $cardinality, $target_type, $target_interface, ['page']);
  }

}
