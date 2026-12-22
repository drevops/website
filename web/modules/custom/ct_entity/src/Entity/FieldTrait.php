<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity;

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Field\EntityReferenceFieldItemListInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Drupal\link\LinkItemInterface;

/**
 * Reads typed values out of the fields of a bundle class.
 *
 * The field traits of every bundle class read through these helpers, so an
 * empty field resolves to the same NULL, empty array or FALSE everywhere. A
 * field missing from the bundle reads as empty, so a field removed from
 * configuration ahead of the code that reads it does not break rendering.
 */
trait FieldTrait {

  /**
   * Gets the item list of a field the bundle carries.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return \Drupal\Core\Field\FieldItemListInterface<covariant \Drupal\Core\Field\FieldItemInterface>|null
   *   The item list, or NULL when the bundle has no such field.
   */
  protected function getFieldItems(string $field_name): ?FieldItemListInterface {
    return $this->hasField($field_name) ? $this->get($field_name) : NULL;
  }

  /**
   * Gets the first value of a field as a string.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return string|null
   *   The value, or NULL when the field is empty or holds an empty string.
   */
  protected function getFieldString(string $field_name): ?string {
    $value = ($this->getFieldItems($field_name)?->getValue() ?? [])[0]['value'] ?? NULL;

    return $value === NULL || $value === '' ? NULL : (string) $value;
  }

  /**
   * Gets every non-empty value of a field as a string.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return string[]
   *   The values, in field order.
   */
  protected function getFieldStrings(string $field_name): array {
    $values = [];

    foreach (($this->getFieldItems($field_name)?->getValue() ?? []) as $item) {
      $value = (string) ($item['value'] ?? '');

      if ($value !== '') {
        $values[] = $value;
      }
    }

    return $values;
  }

  /**
   * Gets the first value of a field as an integer.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return int|null
   *   The value, or NULL when the field is empty.
   */
  protected function getFieldInteger(string $field_name): ?int {
    $value = ($this->getFieldItems($field_name)?->getValue() ?? [])[0]['value'] ?? NULL;

    return $value === NULL || $value === '' ? NULL : (int) $value;
  }

  /**
   * Gets the first value of a field as a boolean.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return bool
   *   The value, or FALSE when the field is empty.
   */
  protected function getFieldBoolean(string $field_name): bool {
    return (bool) (($this->getFieldItems($field_name)?->getValue() ?? [])[0]['value'] ?? FALSE);
  }

  /**
   * Gets the first value of a date field as a date object.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return \Drupal\Core\Datetime\DrupalDateTime|null
   *   The date, or NULL when the field is empty.
   */
  protected function getFieldDate(string $field_name): ?DrupalDateTime {
    $item = $this->getFieldItems($field_name)?->first();
    $date = $item instanceof DateTimeItemInterface && !$item->isEmpty() ? $item->get('date')->getValue() : NULL;

    return $date instanceof DrupalDateTime ? $date : NULL;
  }

  /**
   * Gets the target IDs of a reference field without loading the targets.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return int[]|string[]
   *   The target IDs, in field order: integers when the target entity type
   *   has integer IDs, strings otherwise.
   */
  protected function getFieldTargetIds(string $field_name): array {
    $items = $this->getFieldItems($field_name);
    $ids = array_values(array_filter(array_column($items?->getValue() ?? [], 'target_id'), static fn(mixed $id): bool => $id !== NULL && $id !== ''));

    // Storage loads integer IDs as numeric strings.
    $integer = $items?->getFieldDefinition()->getFieldStorageDefinition()->getPropertyDefinition('target_id')?->getDataType() === 'integer';

    return $integer ? array_map(intval(...), $ids) : array_map(strval(...), $ids);
  }

  /**
   * Gets the non-empty link items of a link field.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return \Drupal\link\LinkItemInterface[]
   *   The link items, in field order.
   */
  protected function getFieldLinks(string $field_name): array {
    $links = [];

    foreach ($this->getFieldItems($field_name) ?? [] as $item) {
      if ($item instanceof LinkItemInterface && !$item->isEmpty()) {
        $links[] = $item;
      }
    }

    return $links;
  }

  /**
   * Gets the entities a reference field points at.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return \Drupal\Core\Entity\EntityInterface[]
   *   The referenced entities that still exist, keyed by field delta.
   */
  protected function getFieldReferencedEntities(string $field_name): array {
    $field = $this->getFieldItems($field_name);

    return $field instanceof EntityReferenceFieldItemListInterface ? $field->referencedEntities() : [];
  }

  /**
   * Gets the first entity a reference field points at.
   *
   * @param string $field_name
   *   The field name.
   *
   * @return \Drupal\Core\Entity\EntityInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  protected function getFieldReferencedEntity(string $field_name): ?EntityInterface {
    $entities = $this->getFieldReferencedEntities($field_name);

    return $entities === [] ? NULL : reset($entities);
  }

}
