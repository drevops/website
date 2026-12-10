<?php

/**
 * @file
 * Steps paragraph preprocessing.
 */

declare(strict_types=1);

use Drupal\do_entity\Entity\Paragraph\Steps;
use Drupal\do_entity\Entity\Paragraph\StepsItem;

/**
 * Implements template_preprocess_paragraph().
 */
function drevops_preprocess_paragraph__steps(array &$variables): void {
  _civictheme_preprocess_paragraph__paragraph_field__theme($variables);
  _civictheme_preprocess_paragraph__paragraph_field__vertical_spacing($variables);
  _civictheme_preprocess_paragraph__paragraph_field__background($variables);
  _civictheme_preprocess_paragraph__paragraph_field__title($variables);
  _civictheme_preprocess_paragraph__paragraph_field__content($variables);
  _drevops_preprocess_paragraph__paragraph_field__steps($variables);
}

/**
 * Pre-process for Steps items paragraph field.
 */
function _drevops_preprocess_paragraph__paragraph_field__steps(array &$variables): void {
  $variables['items'] = [];

  $paragraph = $variables['paragraph'] ?? NULL;
  $steps = $paragraph instanceof Steps ? _drevops_viewable_entities($paragraph->getListItems(), $variables) : [];

  foreach ($steps as $step) {
    if (!$step instanceof StepsItem) {
      continue;
    }

    $variables['items'][] = [
      'title' => _drevops_plain_text($step->getTitle()),
      'body' => _drevops_plain_text($step->getSummaryText()),
      'receive' => _drevops_plain_text($step->getReceive()),
    ];
  }
}
