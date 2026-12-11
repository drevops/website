<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Accessor;

use Drupal\bundle_class_generator\Registry\Field;

/**
 * Maps field storage to the shape of the getter and setter that read it.
 *
 * Each kind has a template of the same name under templates/accessor.
 */
final class AccessorKinds {

  /**
   * Every accessor kind.
   */
  public const array KINDS = [
    'bool',
    'date',
    'daterange',
    'entities',
    'entity',
    'image',
    'int',
    'link',
    'links',
    'string',
    'strings',
    'text',
  ];

  /**
   * Kinds that read only the first value, so multi-value storage is refused.
   */
  private const array SINGLE_ONLY = ['bool', 'date', 'daterange', 'int', 'text'];

  /**
   * Gets the accessor kind of a field.
   *
   * @throws \DomainException
   *   When no kind handles the field's type, cardinality or reference target.
   */
  public static function kind(Field $field): string {
    $single = $field->cardinality === 1;

    $kind = match ($field->type) {
      'boolean' => 'bool',
      'integer', 'list_integer' => 'int',
      'string', 'string_long', 'list_string', 'email', 'telephone' => $single ? 'string' : 'strings',
      'text', 'text_long', 'text_with_summary' => 'text',
      'link' => $single ? 'link' : 'links',
      'datetime' => 'date',
      'daterange' => 'daterange',
      'image' => $single ? 'image' : 'entities',
      'entity_reference', 'entity_reference_revisions', 'file', 'webform' => $single ? 'entity' : 'entities',
      default => throw new \DomainException(sprintf('Field type %s has no accessor kind.', $field->type)),
    };

    if (in_array($kind, ['entity', 'entities'], TRUE) && $field->targetInterface === NULL) {
      throw new \DomainException(sprintf('Target type %s has no entity interface.', $field->targetType ?? ''));
    }

    if (!$single && in_array($kind, self::SINGLE_ONLY, TRUE)) {
      throw new \DomainException(sprintf('Multi-value %s fields have no accessor kind.', $field->type));
    }

    return $kind;
  }

}
