<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity;

/**
 * Reads the field a field interface describes from its docblock.
 *
 * Every field interface names its field in the form "Defines a <entity> with
 * '<field_name>'.", which lets config tests map interfaces to field configs.
 */
final class FieldInterfaceDocblock {

  /**
   * Gets the field name a field interface describes.
   *
   * @param class-string $interface
   *   The field interface.
   *
   * @return string
   *   The field name.
   *
   * @throws \UnexpectedValueException
   *   When the docblock does not name a field.
   */
  public static function fieldName(string $interface): string {
    $doc = (string) new \ReflectionClass($interface)->getDocComment();

    if (!preg_match("/ with '(field_[a-z_]+)'\\./", $doc, $matches)) {
      throw new \UnexpectedValueException(sprintf('%s must name its field in its docblock.', $interface));
    }

    return $matches[1];
  }

}
