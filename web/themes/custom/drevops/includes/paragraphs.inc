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

use Drupal\do_entity\Entity\Paragraph\Divider;
use Drupal\do_entity\Entity\Paragraph\ManualList;

/**
 * Pre-process for the Size paragraph field.
 */
function _drevops_preprocess_paragraph__paragraph_field__size(array &$variables): void {
  $paragraph = $variables['paragraph'] ?? NULL;
  $variables['size'] = $paragraph instanceof Divider ? $paragraph->getSize() : NULL;
}

/**
 * Pre-process for the Alignment paragraph field.
 */
function _drevops_preprocess_paragraph__paragraph_field__alignment(array &$variables): void {
  $paragraph = $variables['paragraph'] ?? NULL;
  $variables['alignment'] = $paragraph instanceof Divider ? $paragraph->getAlignment() : NULL;
}

/**
 * Pre-process for the Layout paragraph field.
 */
function _drevops_preprocess_paragraph__paragraph_field__list_layout(array &$variables): void {
  $paragraph = $variables['paragraph'] ?? NULL;
  $variables['layout'] = $paragraph instanceof ManualList ? $paragraph->getListLayout() : NULL;
}
