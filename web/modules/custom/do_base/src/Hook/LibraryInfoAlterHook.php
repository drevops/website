<?php

declare(strict_types=1);

namespace Drupal\do_base\Hook;

use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\OrderAfter;

/**
 * Library info alter hooks for do_base module.
 */
final readonly class LibraryInfoAlterHook {

  /**
   * Library holding the stylesheets CKEditor 5 loads for the editing area.
   */
  private const string EDITOR_STYLESHEETS = 'internal.drupal.ckeditor5.stylesheets';

  /**
   * Theme whose editor stylesheets the sub-theme rebuilds.
   */
  private const string BASE_THEME = 'civictheme';

  /**
   * Languages the CDN common bundle carries no grammar for.
   *
   * Each is loaded through its own do_base/highlight_js.LANGUAGE library.
   */
  private const array HIGHLIGHT_LANGUAGES = ['apache', 'gherkin', 'nginx'];

  /**
   * Integrity hashes of the CDN scripts highlight_js declares without one.
   */
  private const array HIGHLIGHT_INTEGRITY = [
    'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js' => 'sha384-F/bZzf7p3Joyp5psL90p/p89AZJsndkSoGwRpXcZhleCWhd8SnRuoYo4d0yirjJp',
    'https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.8/clipboard.min.js' => 'sha384-CUdYwYFu8WmBI8h257c5rCd1GQX0KL+zSYV6kyRNY2thW7QqQymKGfTCI1WHwzvy',
  ];

  public function __construct(
    protected ThemeExtensionList $themeExtensionList,
  ) {
  }

  /**
   * Implements hook_library_info_alter().
   */
  #[Hook('library_info_alter', order: new OrderAfter(modules: ['ckeditor5']))]
  public function alter(array &$libraries, string $extension): void {
    if ($extension === 'highlight_js' && isset($libraries['highlight_js.custom'])) {
      foreach (self::HIGHLIGHT_LANGUAGES as $language) {
        $libraries['highlight_js.custom']['dependencies'][] = 'do_base/highlight_js.' . $language;
      }
    }

    if ($extension === 'highlight_js') {
      foreach (array_intersect_key(self::HIGHLIGHT_INTEGRITY, $libraries['highlight_js.js']['js'] ?? []) as $url => $integrity) {
        $libraries['highlight_js.js']['js'][$url]['attributes'] = [
          'integrity' => $integrity,
          'crossorigin' => 'anonymous',
        ];
      }
    }

    if ($extension === 'default_admin' && isset($libraries['media_library'])) {
      $libraries['media_library']['dependencies'][] = 'do_base/media_library';
    }

    if ($extension === 'ckeditor5' && isset($libraries[self::EDITOR_STYLESHEETS]['css']['theme'])) {
      // The base theme's stylesheets are merged into this list and .info.yml
      // cannot override them. Its build imports Google Fonts, which the policy
      // blocks, and a blocked @import fails the whole stylesheet.
      $libraries[self::EDITOR_STYLESHEETS]['css']['theme'] = $this->withoutBaseTheme($libraries[self::EDITOR_STYLESHEETS]['css']['theme']);
    }
  }

  /**
   * Filters out stylesheets that belong to the base theme.
   *
   * @param array<string, array<string, mixed>> $stylesheets
   *   Stylesheets keyed by path. A theme's own files are keyed from the
   *   docroot, with a leading slash; the key can also be an external URL or a
   *   path into the files directory.
   *
   * @return array<string, array<string, mixed>>
   *   The stylesheets that are not files of the base theme.
   */
  protected function withoutBaseTheme(array $stylesheets): array {
    if (!$this->themeExtensionList->exists(self::BASE_THEME)) {
      return $stylesheets;
    }

    $base_theme_path = $this->themeExtensionList->getPath(self::BASE_THEME) . '/';

    return array_filter($stylesheets, static fn(string $path): bool => !str_starts_with(ltrim($path, '/'), $base_theme_path), ARRAY_FILTER_USE_KEY);
  }

}
