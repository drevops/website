<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit\Entity;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\do_base\Entity\FieldTrait;

/**
 * Uses the field readers with every reader made public.
 */
class FieldTraitHost {

  use FieldTrait {
    getFieldString as public;
    getFieldStrings as public;
    getFieldInteger as public;
    getFieldBoolean as public;
    getFieldTargetIds as public;
    getFieldLinks as public;
    getFieldReferencedEntities as public;
    getFieldReferencedEntity as public;
  }

  /**
   * Constructs the host around 1 field item list.
   *
   * @param \Drupal\Core\Field\FieldItemListInterface<covariant \Drupal\Core\Field\FieldItemInterface> $field
   *   The field item list every field name resolves to.
   */
  public function __construct(
    protected FieldItemListInterface $field,
  ) {}

  /**
   * Returns the field item list for any field name.
   *
   * @return \Drupal\Core\Field\FieldItemListInterface<covariant \Drupal\Core\Field\FieldItemInterface>
   *   The field item list.
   */
  public function get(string $field_name): FieldItemListInterface {
    return $this->field;
  }

}
