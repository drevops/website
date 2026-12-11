<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Scheme;

/**
 * A file a scheme asks the generator to render.
 */
final class GeneratedFile {

  /**
   * Constructs the file description.
   *
   * @param string $module
   *   The module the file belongs to.
   * @param string $path
   *   The path relative to the module directory.
   * @param string $template
   *   The template, relative to the template directory.
   * @param array<string, mixed> $variables
   *   The template variables.
   * @param bool $scaffold
   *   Whether the file is written only when missing and never overwritten.
   */
  public function __construct(
    public readonly string $module,
    public readonly string $path,
    public readonly string $template,
    public readonly array $variables,
    public readonly bool $scaffold = FALSE,
  ) {}

}
