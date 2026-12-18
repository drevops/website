<?php

declare(strict_types=1);

namespace Drupal\do_base\Hook;

use Drupal\Core\File\Exception\FileException;
use Drupal\Core\File\FileSystemInterface;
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
    protected FileSystemInterface $fileSystem,
    #[Autowire(service: 'logger.channel.do_base')]
    protected LoggerInterface $logger,
  ) {}

  /**
   * Implements hook_file_presave().
   */
  #[Hook('file_presave')]
  public function presave(FileInterface $file): void {
    if (!$file->isNew() || $file->getMimeType() !== SvgSanitizer::MIME_TYPE) {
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

    if (!is_writable($uri) || file_put_contents($uri, $clean) !== strlen($clean)) {
      // A file that still holds unchecked markup is removed and the save
      // fails, so the files directory never serves it.
      $this->deleteFile($uri);

      throw new \RuntimeException(sprintf('Could not write sanitized markup to %s.', $uri));
    }

    $file->setSize(strlen($clean));
  }

  /**
   * Deletes a file, logging a failure instead of raising it.
   */
  protected function deleteFile(string $uri): void {
    try {
      $this->fileSystem->delete($uri);
    }
    catch (FileException $exception) {
      $this->logger->error('Could not delete @uri after a failed sanitize: @message', [
        '@uri' => $uri,
        '@message' => $exception->getMessage(),
      ]);
    }
  }

}
