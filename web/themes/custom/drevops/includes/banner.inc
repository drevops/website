<?php

/**
 * @file
 * DrevOps Banner paragraph component.
 */

declare(strict_types=1);

use Drupal\civictheme\CivicthemeConstants;
use Drupal\Component\Render\MarkupInterface;
use Drupal\Core\Render\Markup;
use Drupal\ct_entity\Entity\BlockContent\Banner;
use Drupal\ct_entity\Entity\Node\BannerBackgroundFieldInterface;
use Drupal\ct_entity\Entity\Node\BannerFeaturedImageFieldInterface;
use Drupal\ct_entity\Entity\Node\BannerTypeFieldInterface;
use Drupal\media\MediaInterface;

/**
 * Pre-process for Banner block.
 *
 * @see _civictheme_preprocess_block__civictheme_banner()
 * @see https://www.drupal.org/project/civictheme/issues/3525185
 */
function _drevops_preprocess_block__civictheme_banner(array &$variables): void {
  if ($variables['base_plugin_id'] !== 'block_content') {
    return;
  }

  $block = $variables['elements']['content']['#block_content'] ?? NULL;
  if (!$block instanceof Banner) {
    return;
  }

  // Finds a banner type.
  $type = $block->getBannerType() ?? CivicthemeConstants::BANNER_TYPE_DEFAULT;
  $route_match = \Drupal::routeMatch();
  $node = $route_match->getParameter('node_revision') ?: $route_match->getParameter('node');
  if ($node instanceof BannerTypeFieldInterface) {
    $node_type = $node->getBannerType() ?? CivicthemeConstants::INHERIT;
    $type = $node_type === CivicthemeConstants::INHERIT ? $type : $node_type;
  }

  $variables['type'] = $type;

  // Adds extra top padding for the banner when additional spacing is needed.
  $variables['with_offset'] = civictheme_get_theme_config_manager()->load('components.header.is_sticky', FALSE);

  // Fix double HTML escaping for banner title.
  // CivicTheme uses Xss::filter() on the title, which escapes HTML entities.
  // When Twig outputs this with {{ title }}, it escapes again.
  // Wrap in Markup to prevent double escaping.
  // Only process if title is a string (not an array or object).
  // @phpstan-ignore-next-line instanceof.alwaysFalse
  if (!empty($variables['title']) && is_string($variables['title']) && !($variables['title'] instanceof MarkupInterface)) {
    $variables['title'] = Markup::create($variables['title']);
  }

  _drevops_banner_apply_image_styles($variables, $block, $node, $type);
}

/**
 * Re-resolves banner images through image styles.
 *
 * CivicTheme resolves both of them with no style, which yields the URL of the
 * original upload.
 *
 * The 'card' type shows the featured image whole at its own ratio, so it uses
 * a style that scales without cropping.
 *
 * @see civictheme_media_image_get_variables()
 */
function _drevops_banner_apply_image_styles(array &$variables, Banner $block, mixed $node, string $type): void {
  $background = $node instanceof BannerBackgroundFieldInterface ? _drevops_viewable_entity($node->getBannerBackground(), $variables) : NULL;
  $background ??= _drevops_viewable_entity($block->getBackgroundImage(), $variables);

  if ($background instanceof MediaInterface) {
    $variables['background_image'] = civictheme_media_image_get_variables($background, 'banner_background');
  }

  $featured = $node instanceof BannerFeaturedImageFieldInterface ? _drevops_viewable_entity($node->getBannerFeaturedImage(), $variables) : NULL;
  $featured ??= _drevops_viewable_entity($block->getFeaturedImage(), $variables);

  if (!$featured instanceof MediaInterface) {
    return;
  }

  // Style names stay literal arguments, so ImageStyleConfigTest can scan them.
  $variables['featured_image'] = $type === 'card'
    ? civictheme_media_image_get_variables($featured, 'banner_card')
    : civictheme_media_image_get_variables($featured, 'banner_featured');
}

/**
 * Pre-process breadcrumb to fix double HTML escaping issue.
 *
 * CivicTheme's _civictheme_preprocess_block__civictheme_banner__breadcrumb()
 * uses Xss::filter() which returns a plain string. When this string is output
 * in Twig with {{ link.text }}, Twig auto-escapes it again, causing & to
 * display as &amp;.
 *
 * This function wraps the filtered text in Markup objects so Twig knows
 * they're already safe.
 *
 * @see _civictheme_preprocess_block__civictheme_banner__breadcrumb()
 */
function _drevops_preprocess_block__civictheme_banner__breadcrumb(array &$variables): void {
  if (empty($variables['breadcrumb']['links'])) {
    return;
  }

  // Wrap breadcrumb link text in Markup to prevent double escaping.
  // Only process if text is a string (not an array or object).
  foreach ($variables['breadcrumb']['links'] as &$link) {
    // @phpstan-ignore-next-line instanceof.alwaysFalse
    if (!empty($link['text']) && is_string($link['text']) && !($link['text'] instanceof MarkupInterface)) {
      $link['text'] = Markup::create($link['text']);
    }
  }
}
