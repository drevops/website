<?php

/**
 * @file
 * Paragraph-related theme helpers.
 *
 * Used as a unified place to populate variables.
 *
 * For readability, similar paragraph and node functions are grouped together
 * and sorted alphabetically.
 */

declare(strict_types=1);

use Drupal\do_entity\Entity\Paragraph\AlignmentFieldInterface;
use Drupal\do_entity\Entity\Paragraph\ListLayoutFieldInterface;
use Drupal\do_entity\Entity\Paragraph\SizeFieldInterface;

/**
 * Pre-process for the Size paragraph field.
 */
function _drevops_preprocess_paragraph__paragraph_field__size(array &$variables): void {
  $paragraph = $variables['paragraph'] ?? NULL;
  $variables['size'] = $paragraph instanceof SizeFieldInterface ? $paragraph->getSize() : NULL;
}

/**
 * Pre-process for the Alignment paragraph field.
 */
function _drevops_preprocess_paragraph__paragraph_field__alignment(array &$variables): void {
  $paragraph = $variables['paragraph'] ?? NULL;
  $variables['alignment'] = $paragraph instanceof AlignmentFieldInterface ? $paragraph->getAlignment() : NULL;
}

/**
 * Pre-process for the Layout paragraph field.
 */
function _drevops_preprocess_paragraph__paragraph_field__list_layout(array &$variables): void {
  $paragraph = $variables['paragraph'] ?? NULL;
  $variables['layout'] = $paragraph instanceof ListLayoutFieldInterface ? $paragraph->getListLayout() : NULL;
}
