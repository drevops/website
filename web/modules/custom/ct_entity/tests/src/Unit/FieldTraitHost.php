<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\ct_entity\Entity\FieldTrait;

/**
 * Uses the field readers with every reader made public.
 */
class FieldTraitHost {

  use FieldTrait {
    getFieldString as public;
    getFieldStrings as public;
    getFieldInteger as public;
    getFieldBoolean as public;
    getFieldDate as public;
    getFieldTargetIds as public;
    getFieldLinks as public;
    getFieldReferencedEntities as public;
    getFieldReferencedEntity as public;
  }

  /**
   * Constructs the host around 1 field item list.
   *
   * @param \Drupal\Core\Field\FieldItemListInterface<covariant \Drupal\Core\Field\FieldItemInterface>|null $field
   *   The field item list every field name resolves to, or NULL for a host
   *   that carries no fields.
   */
  public function __construct(
    protected ?FieldItemListInterface $field,
  ) {}

  /**
   * Checks whether the host carries a field.
   */
  public function hasField(string $field_name): bool {
    return $this->field instanceof FieldItemListInterface;
  }

  /**
   * Returns the field item list for any field name.
   *
   * @return \Drupal\Core\Field\FieldItemListInterface<covariant \Drupal\Core\Field\FieldItemInterface>
   *   The field item list.
   */
  public function get(string $field_name): FieldItemListInterface {
    if (!$this->field instanceof FieldItemListInterface) {
      throw new \InvalidArgumentException(sprintf('Field %s is unknown.', $field_name));
    }

    return $this->field;
  }

}
