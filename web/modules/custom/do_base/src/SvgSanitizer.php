<?php

declare(strict_types=1);

namespace Drupal\do_base;

use Drupal\file\FileInterface;
use enshrined\svgSanitize\Sanitizer;

/**
 * Strips scripts, event handlers and remote references from SVG markup.
 *
 * Files under public:// are served from the site's origin, so script inside an
 * uploaded SVG runs as the site when the file is opened directly.
 */
final class SvgSanitizer {

  /**
   * MIME type of an SVG file.
   */
  public const string MIME_TYPE = 'image/svg+xml';

  /**
   * Checks whether a value is an SVG file.
   *
   * @phpstan-assert-if-true \Drupal\file\FileInterface $file
   */
  public static function isSvg(mixed $file): bool {
    return $file instanceof FileInterface && $file->getMimeType() === self::MIME_TYPE;
  }

  /**
   * Returns the sanitized markup.
   *
   * @param string $markup
   *   SVG markup.
   *
   * @return string|null
   *   The markup with unsafe elements and attributes removed, or NULL when it
   *   does not parse as SVG.
   */
  public function sanitize(string $markup): ?string {
    // The library keeps per-run state, so each call gets its own instance.
    $sanitizer = new Sanitizer();
    $sanitizer->removeRemoteReferences(TRUE);
    $clean = $sanitizer->sanitize($markup);

    return is_string($clean) && trim($clean) !== '' ? $clean : NULL;
  }

  /**
   * Returns the sanitized markup of a file.
   *
   * @param string $uri
   *   Path or stream wrapper URI of the file.
   *
   * @return string|null
   *   The sanitized markup, or NULL when the file cannot be read or does not
   *   parse as SVG.
   */
  public function sanitizeFile(string $uri): ?string {
    if (!is_file($uri) || !is_readable($uri)) {
      return NULL;
    }

    $markup = file_get_contents($uri);

    return $markup === FALSE ? NULL : $this->sanitize($markup);
  }

}
