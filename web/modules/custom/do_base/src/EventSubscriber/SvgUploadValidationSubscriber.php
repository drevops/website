<?php

declare(strict_types=1);

namespace Drupal\do_base\EventSubscriber;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\do_base\SvgSanitizer;
use Drupal\file\Validation\FileValidationEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Validator\ConstraintViolation;

/**
 * Rejects an SVG upload that does not parse as SVG.
 *
 * Such a file cannot be sanitized when it is saved, so it never reaches the
 * files directory.
 */
final class SvgUploadValidationSubscriber implements EventSubscriberInterface {

  use StringTranslationTrait;

  public function __construct(
    protected SvgSanitizer $svgSanitizer,
  ) {}

  /**
   * Adds a violation for an SVG file whose markup does not parse.
   */
  public function onFileValidation(FileValidationEvent $event): void {
    $file = $event->file;

    if ($file->getMimeType() !== SvgSanitizer::MIME_TYPE ||$this->svgSanitizer->sanitizeFile($file->getFileUri()) !== NULL) {
      return;
    }

    $message = $this->t('The file %name is not a valid SVG image.', ['%name' => $file->getFilename()]);
    $event->violations->add(new ConstraintViolation($message, (string) $message, [], $file, '', $file->getFileUri()));
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [FileValidationEvent::class => 'onFileValidation'];
  }

}
