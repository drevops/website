<?php

declare(strict_types=1);

namespace Drupal\do_base\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\do_base\SvgSanitizer;
use Drupal\file\FileInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Sanitizes SVG files before they are recorded.
 */
final class SvgFileHook {

  public function __construct(
    protected SvgSanitizer $svgSanitizer,
    #[Autowire(service: 'logger.channel.do_base')]
    protected LoggerInterface $logger,
  ) {}

  /**
   * Implements hook_file_presave().
   */
  #[Hook('file_presave')]
  public function presave(FileInterface $file): void {
    if (!$file->isNew() || !SvgSanitizer::isSvg($file)) {
      return;
    }

    $uri = $file->getFileUri();

    if (!is_file($uri)) {
      return;
    }

    $clean = $this->svgSanitizer->sanitizeFile($uri);

    // Upload validation rejects unparseable SVG, so this only catches a file
    // saved without it. An empty file is served instead of unchecked markup.
    if ($clean === NULL) {
      $this->logger->warning('Emptied @uri because it does not parse as SVG.', ['@uri' => $uri]);
      $clean = '';
    }

    file_put_contents($uri, $clean);
    $file->setSize(strlen($clean));
  }

}
