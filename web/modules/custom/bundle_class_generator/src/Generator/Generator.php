<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Generator;

use Drupal\bundle_class_generator\Scheme\GeneratedFile;
use Drupal\bundle_class_generator\Scheme\HierarchySchemeInterface;
use DrupalCodeGenerator\Helper\Renderer\TwigRenderer;
use DrupalCodeGenerator\Twig\TwigEnvironment;
use Psr\Log\NullLogger;
use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\UnifiedDiffOutputBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Loader\FilesystemLoader;

/**
 * Renders the files a scheme lists and compares them with the files on disk.
 *
 * The generator makes no decisions: the same files and variables always
 * render the same content.
 */
final class Generator {

  /**
   * The marker every generated file carries.
   */
  public const string MARKER = '@generated bundle_class_generator';

  /**
   * The directories pruning looks for generated files in.
   */
  protected const array PRUNE_DIRECTORIES = ['src', 'tests/src'];

  /**
   * The directory holding the module's templates.
   */
  protected readonly string $templateDirectory;

  public function __construct(
    ?string $template_directory = NULL,
    protected readonly Filesystem $filesystem = new Filesystem(),
  ) {
    $this->templateDirectory = $template_directory ?? dirname(__DIR__, 2) . '/templates';
  }

  /**
   * Renders files and compares each with the file on disk.
   *
   * @param \Drupal\bundle_class_generator\Scheme\HierarchySchemeInterface $scheme
   *   The scheme that listed the files.
   * @param list<\Drupal\bundle_class_generator\Scheme\GeneratedFile> $files
   *   The files.
   * @param array<string, string> $destinations
   *   The directory of each module.
   * @param string|null $templates
   *   A directory whose templates take precedence over the module's own.
   * @param bool $prune
   *   Whether to report generated files the plan no longer produces.
   *
   * @return list<\Drupal\bundle_class_generator\Generator\FileResult>
   *   The results, in file order, followed by deletions.
   */
  public function compare(HierarchySchemeInterface $scheme, array $files, array $destinations, ?string $templates = NULL, bool $prune = FALSE): array {
    $renderer = $this->renderer($scheme, $templates);
    $results = [];
    $produced = [];

    foreach ($files as $file) {
      $directory = $destinations[$file->module] ?? throw new \InvalidArgumentException(sprintf('No destination was given for module %s.', $file->module));
      $absolute = $directory . '/' . $file->path;
      $produced[$absolute] = TRUE;
      $old = is_file($absolute) ? (string) file_get_contents($absolute) : NULL;

      if ($file->scaffold && $old !== NULL) {
        $results[] = new FileResult($file->module, $file->path, $absolute, FileResult::PRESERVED, $old, $old);
        continue;
      }

      $new = $this->render($renderer, $file);
      $status = match (TRUE) {
        $old === NULL => FileResult::CREATED,
        $old === $new => FileResult::UNCHANGED,
        default => FileResult::UPDATED,
      };
      $results[] = new FileResult($file->module, $file->path, $absolute, $status, $old ?? '', $new);
    }

    if ($prune) {
      foreach ($destinations as $module => $directory) {
        foreach ($this->generatedFiles($directory) as $path => $content) {
          if (!isset($produced[$directory . '/' . $path])) {
            $results[] = new FileResult($module, $path, $directory . '/' . $path, FileResult::DELETED, $content, '');
          }
        }
      }
    }

    return $results;
  }

  /**
   * Applies results to disk.
   *
   * @param list<\Drupal\bundle_class_generator\Generator\FileResult> $results
   *   The results of compare().
   *
   * @throws \Symfony\Component\Filesystem\Exception\IOException
   *   When a file cannot be written or deleted.
   */
  public function apply(array $results): void {
    foreach ($results as $result) {
      match ($result->status) {
        FileResult::CREATED, FileResult::UPDATED => $this->filesystem->dumpFile($result->absolutePath, $result->new),
        FileResult::DELETED => $this->filesystem->remove($result->absolutePath),
        default => NULL,
      };
    }
  }

  /**
   * Renders a unified diff of a result.
   */
  public function diff(FileResult $result): string {
    $header = sprintf("--- a/%s/%s\n+++ b/%s/%s\n", $result->module, $result->path, $result->module, $result->path);

    return new Differ(new UnifiedDiffOutputBuilder($header))->diff($result->old, $result->new);
  }

  /**
   * Checks whether a file's content carries the generated marker.
   */
  public static function isGenerated(string $content): bool {
    return str_contains($content, ' * ' . self::MARKER . "\n");
  }

  /**
   * Creates a renderer looking up templates in override, scheme, then root.
   */
  protected function renderer(HierarchySchemeInterface $scheme, ?string $templates): TwigRenderer {
    $paths = [$this->templateDirectory . '/' . $scheme->templateDirectory(), $this->templateDirectory];

    if ($templates !== NULL) {
      if (!is_dir($templates)) {
        throw new \InvalidArgumentException(sprintf('The template directory %s does not exist.', $templates));
      }

      array_unshift($paths, $templates);
    }

    $twig = new TwigEnvironment(new FilesystemLoader($paths), ['autoescape' => FALSE, 'strict_variables' => TRUE]);
    $twig->addExtension(new TwigExtension());
    $renderer = new TwigRenderer($twig);
    $renderer->setLogger(new NullLogger());

    return $renderer;
  }

  /**
   * Renders 1 file.
   */
  protected function render(TwigRenderer $renderer, GeneratedFile $file): string {
    return $renderer->render($file->template, $file->variables);
  }

  /**
   * Lists the generated files under a module directory.
   *
   * @return array<string, string>
   *   File contents, keyed by path relative to the directory.
   */
  protected function generatedFiles(string $directory): array {
    $files = [];

    foreach (self::PRUNE_DIRECTORIES as $subdirectory) {
      if (!is_dir($directory . '/' . $subdirectory)) {
        continue;
      }

      $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory . '/' . $subdirectory, \FilesystemIterator::SKIP_DOTS));

      foreach ($iterator as $file) {
        $path = (string) $file->getPathname();
        $content = (string) file_get_contents($path);

        if (str_ends_with($path, '.php') && self::isGenerated($content)) {
          $files[substr($path, strlen($directory) + 1)] = $content;
        }
      }
    }

    ksort($files);

    return $files;
  }

}
