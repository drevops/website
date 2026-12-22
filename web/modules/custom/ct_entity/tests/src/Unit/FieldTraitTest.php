<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Field\EntityReferenceFieldItemListInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemList;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\TypedData\DataDefinitionInterface;
use Drupal\Core\TypedData\TypedDataInterface;
use Drupal\ct_entity\Entity\FieldTrait;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Drupal\link\LinkItemInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the typed field readers shared by every bundle class.
 */
#[CoversTrait(FieldTrait::class)]
#[Group('ct_entity')]
class FieldTraitTest extends UnitTestCase {

  /**
   * Tests reading the first value as a string.
   */
  #[DataProvider('dataProviderGetFieldString')]
  public function testGetFieldString(array $value, ?string $expected): void {
    $this->assertSame($expected, $this->subject($this->field($value))->getFieldString('field_test'));
  }

  /**
   * Data provider for testGetFieldString.
   */
  public static function dataProviderGetFieldString(): \Iterator {
    yield 'empty field' => [[], NULL];
    yield 'empty string' => [[['value' => '']], NULL];
    yield 'NULL value' => [[['value' => NULL]], NULL];
    yield 'string' => [[['value' => 'Climate']], 'Climate'];
    yield 'zero string' => [[['value' => '0']], '0'];
    yield 'integer' => [[['value' => 5]], '5'];
    yield 'first of several' => [[['value' => 'a'], ['value' => 'b']], 'a'];
  }

  /**
   * Tests reading every non-empty value as a string.
   */
  #[DataProvider('dataProviderGetFieldStrings')]
  public function testGetFieldStrings(array $value, array $expected): void {
    $this->assertSame($expected, $this->subject($this->field($value))->getFieldStrings('field_test'));
  }

  /**
   * Data provider for testGetFieldStrings.
   */
  public static function dataProviderGetFieldStrings(): \Iterator {
    yield 'empty field' => [[], []];
    yield 'skips empty values' => [[['value' => 'a'], ['value' => ''], ['value' => NULL], ['value' => 'b']], ['a', 'b']];
    yield 'keeps zero' => [[['value' => '0']], ['0']];
  }

  /**
   * Tests reading the first value as an integer.
   */
  #[DataProvider('dataProviderGetFieldInteger')]
  public function testGetFieldInteger(array $value, ?int $expected): void {
    $this->assertSame($expected, $this->subject($this->field($value))->getFieldInteger('field_test'));
  }

  /**
   * Data provider for testGetFieldInteger.
   */
  public static function dataProviderGetFieldInteger(): \Iterator {
    yield 'empty field' => [[], NULL];
    yield 'empty string' => [[['value' => '']], NULL];
    yield 'numeric string' => [[['value' => '2024']], 2024];
    yield 'zero' => [[['value' => 0]], 0];
  }

  /**
   * Tests reading the first value as a boolean.
   */
  #[DataProvider('dataProviderGetFieldBoolean')]
  public function testGetFieldBoolean(array $value, bool $expected): void {
    $this->assertSame($expected, $this->subject($this->field($value))->getFieldBoolean('field_test'));
  }

  /**
   * Data provider for testGetFieldBoolean.
   */
  public static function dataProviderGetFieldBoolean(): \Iterator {
    yield 'empty field' => [[], FALSE];
    yield 'stored zero' => [[['value' => '0']], FALSE];
    yield 'stored one' => [[['value' => '1']], TRUE];
    yield 'boolean true' => [[['value' => TRUE]], TRUE];
  }

  /**
   * Tests reading the first value as a date.
   */
  #[DataProvider('dataProviderGetFieldDate')]
  public function testGetFieldDate(string $item_type, bool $is_empty, bool $expected): void {
    $date = $this->createMock(DrupalDateTime::class);
    $property = $this->createMock(TypedDataInterface::class);
    $property->method('getValue')->willReturn($date);

    $item = $item_type === 'date' ? $this->createMockForIntersectionOfInterfaces([FieldItemInterface::class, DateTimeItemInterface::class]) : $this->createMock(FieldItemInterface::class);
    $item->method('isEmpty')->willReturn($is_empty);
    $item->method('get')->with('date')->willReturn($property);

    $field = $this->createMock(FieldItemListInterface::class);
    $field->method('first')->willReturn($item);

    $this->assertSame($expected ? $date : NULL, $this->subject($field)->getFieldDate('field_test'));
  }

  /**
   * Data provider for testGetFieldDate.
   */
  public static function dataProviderGetFieldDate(): \Iterator {
    yield 'filled date item' => ['date', FALSE, TRUE];
    yield 'empty date item' => ['date', TRUE, FALSE];
    yield 'not a date item' => ['other', FALSE, FALSE];
  }

  /**
   * Tests reading target IDs without loading the targets.
   */
  #[DataProvider('dataProviderGetFieldTargetIds')]
  public function testGetFieldTargetIds(array $value, string $id_type, array $expected): void {
    $property = $this->createMock(DataDefinitionInterface::class);
    $property->method('getDataType')->willReturn($id_type);
    $storage = $this->createMock(FieldStorageDefinitionInterface::class);
    $storage->method('getPropertyDefinition')->with('target_id')->willReturn($property);
    $definition = $this->createMock(FieldDefinitionInterface::class);
    $definition->method('getFieldStorageDefinition')->willReturn($storage);
    $field = $this->createMock(FieldItemListInterface::class);
    $field->method('getValue')->willReturn($value);
    $field->method('getFieldDefinition')->willReturn($definition);

    $this->assertSame($expected, $this->subject($field)->getFieldTargetIds('field_test'));
  }

  /**
   * Data provider for testGetFieldTargetIds.
   */
  public static function dataProviderGetFieldTargetIds(): \Iterator {
    yield 'empty field' => [[], 'integer', []];
    yield 'integer IDs loaded as strings' => [[['target_id' => '3'], ['target_id' => '5']], 'integer', [3, 5]];
    yield 'string IDs' => [[['target_id' => 'page'], ['target_id' => '5']], 'string', ['page', '5']];
    yield 'skips unsaved targets' => [[['target_id' => NULL], ['target_id' => ''], ['target_id' => 7]], 'integer', [7]];
  }

  /**
   * Tests reading the non-empty link items of a field.
   */
  public function testGetFieldLinks(): void {
    $link = $this->createMock(LinkItemInterface::class);
    $link->method('isEmpty')->willReturn(FALSE);
    $empty = $this->createMock(LinkItemInterface::class);
    $empty->method('isEmpty')->willReturn(TRUE);

    $field = $this->getMockBuilder(FieldItemList::class)->disableOriginalConstructor()->onlyMethods(['getIterator'])->getMock();
    $field->method('getIterator')->willReturn(new \ArrayIterator([$link, $empty, new \stdClass()]));

    $this->assertSame([$link], $this->subject($field)->getFieldLinks('field_test'));
  }

  /**
   * Tests reading the entities a reference field points at.
   */
  public function testGetFieldReferencedEntities(): void {
    $first = $this->createMock(EntityInterface::class);
    $second = $this->createMock(EntityInterface::class);
    $field = $this->createMock(EntityReferenceFieldItemListInterface::class);
    $field->method('referencedEntities')->willReturn([0 => $first, 2 => $second]);

    $subject = $this->subject($field);

    $this->assertSame([0 => $first, 2 => $second], $subject->getFieldReferencedEntities('field_test'));
    $this->assertSame($first, $subject->getFieldReferencedEntity('field_test'));
  }

  /**
   * Tests that a field which holds no references resolves to nothing.
   */
  #[DataProvider('dataProviderGetFieldReferencedEntitiesEmpty')]
  public function testGetFieldReferencedEntitiesEmpty(bool $is_reference_field): void {
    $field = $is_reference_field ? $this->createMock(EntityReferenceFieldItemListInterface::class) : $this->createMock(FieldItemListInterface::class);

    if ($field instanceof EntityReferenceFieldItemListInterface) {
      $field->method('referencedEntities')->willReturn([]);
    }

    $subject = $this->subject($field);

    $this->assertSame([], $subject->getFieldReferencedEntities('field_test'));
    $this->assertNull($subject->getFieldReferencedEntity('field_test'));
  }

  /**
   * Data provider for testGetFieldReferencedEntitiesEmpty.
   */
  public static function dataProviderGetFieldReferencedEntitiesEmpty(): \Iterator {
    yield 'empty reference field' => [TRUE];
    yield 'not a reference field' => [FALSE];
  }

  /**
   * Tests that a field missing from the bundle reads as empty.
   */
  public function testMissingFieldReadsAsEmpty(): void {
    $subject = new FieldTraitHost(NULL);

    $this->assertNull($subject->getFieldString('field_test'));
    $this->assertSame([], $subject->getFieldStrings('field_test'));
    $this->assertNull($subject->getFieldInteger('field_test'));
    $this->assertFalse($subject->getFieldBoolean('field_test'));
    $this->assertNull($subject->getFieldDate('field_test'));
    $this->assertSame([], $subject->getFieldTargetIds('field_test'));
    $this->assertSame([], $subject->getFieldLinks('field_test'));
    $this->assertSame([], $subject->getFieldReferencedEntities('field_test'));
    $this->assertNull($subject->getFieldReferencedEntity('field_test'));
  }

  /**
   * Creates a field item list returning the given raw value.
   *
   * @return \Drupal\Core\Field\FieldItemListInterface<covariant \Drupal\Core\Field\FieldItemInterface>
   *   The field item list.
   */
  protected function field(array $value): FieldItemListInterface {
    $field = $this->createMock(FieldItemListInterface::class);
    $field->method('getValue')->willReturn($value);

    return $field;
  }

  /**
   * Creates a host for the trait around a field item list.
   *
   * @param \Drupal\Core\Field\FieldItemListInterface<covariant \Drupal\Core\Field\FieldItemInterface> $field
   *   The field item list every field name resolves to.
   */
  protected function subject(FieldItemListInterface $field): FieldTraitHost {
    return new FieldTraitHost($field);
  }

}
