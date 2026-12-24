<?php

/**
 * @file
 * Card paragraphs related functions.
 */

declare(strict_types=1);

use Drupal\civictheme\CivicthemeConstants;
use Drupal\Component\Utility\Unicode;
use Drupal\Component\Utility\Xss;
use Drupal\Core\Render\Markup;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\text\TextSummary;

/**
 * Implements template_preprocess_paragraph().
 */
function drevops_preprocess_paragraph__civictheme_promo_card(array &$variables): void {
  _drevops_preprocess_paragraph__paragraph_field__summary($variables);
}

/**
 * Pre-process for the Summary paragraph field.
 */
function _drevops_preprocess_paragraph__paragraph_field__summary(array &$variables): void {
  $paragraph = $variables['paragraph'] ?? NULL;

  if (!$paragraph instanceof ParagraphInterface || !$paragraph instanceof SummaryFieldInterface) {
    return;
  }

  $summary = $paragraph->getSummaryText();

  if (empty($summary)) {
    return;
  }

  $length = CivicthemeConstants::COMPONENT_SUMMARY_DEFAULT_LENGTH;

  $component_name = _civictheme_get_configurable_component_name_from_bundle($paragraph->bundle());
  if ($component_name) {
    $length = civictheme_get_theme_config_manager()->loadForComponent($component_name, 'summary_length', CivicthemeConstants::COMPONENT_SUMMARY_DEFAULT_LENGTH);
  }

  $default_summary_length = \Drupal::config('text.settings')->get('default_summary_length');
  $summary_trimmed = (string) \Drupal::service(TextSummary::class)->generate($summary, NULL, (int) $default_summary_length);

  if (!_civictheme_feature_is_optedout('process', CivicthemeConstants::OPTOUT_SUMMARY_HIDE_ELLIPSIS)) {
    $summary_trimmed = Unicode::truncate($summary_trimmed, $length, TRUE, TRUE);
  }

  // Truncation can cut a tag in half, so the filter runs on the final text.
  $variables['summary'] = Markup::create(Xss::filter($summary_trimmed, [...Xss::getHtmlTagList(), 'br']));
}
