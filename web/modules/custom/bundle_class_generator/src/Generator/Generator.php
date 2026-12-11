<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Generator;

use Drupal\bundle_class_generator\Merge\FileMerger;
use Drupal\bundle_class_generator\Merge\MemberSplitter;
use Drupal\bundle_class_generator\Merge\MemberState;
use Drupal\bundle_class_generator\Merge\Members;
use Drupal\bundle_class_generator\Merge\Merged;
use Drupal\bundle_class_generator\Merge\MergePolicy;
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
 * Renders the files a scheme lists and merges them with the files on disk.
 *
 * The same files and variables always render the same content. What reaches
 * the disk also depends on the recorded hashes and the merge policy.
 */
final readonly class Generator {

  /**
   * The directory holding the module's templates.
   */
  protected string $templateDirectory;

  public function __construct(
    ?string $template_directory = NULL,
    protected Filesystem $filesystem = new Filesystem(),
    protected FileMerger $fileMerger = new FileMerger(),
    protected MemberSplitter $memberSplitter = new MemberSplitter(),
  ) {
    $this->templateDirectory = $template_directory ?? dirname(__DIR__, 2) . '/templates';
  }

  /**
   * Renders files and merges each with the file on disk.
   *
   * A recorded file the scheme no longer lists is retired: deleted when it
   * is unedited, or kept by the policy when it was edited.
   *
   * @param \Drupal\bundle_class_generator\Scheme\HierarchySchemeInterface $scheme
   *   The scheme that listed the files.
   * @param list<\Drupal\bundle_class_generator\Scheme\GeneratedFile> $files
   *   The files.
   * @param array<string, string> $destinations
   *   The directory of each module.
   * @param string|null $templates
   *   A directory whose templates take precedence over the module's own.
   * @param array<string, array<string, array{hash: string, members: array<string, string>}>> $records
   *   The hashes recorded when the files were last generated, keyed by module
   *   and path.
   * @param \Drupal\bundle_class_generator\Merge\MergePolicy $policy
   *   What to do with edited, deleted and obsolete code.
   *
   * @return list<\Drupal\bundle_class_generator\Generator\FileResult>
   *   The results, in file order, followed by retired files.
   */
  public function compare(HierarchySchemeInterface $scheme, array $files, array $destinations, ?string $templates = NULL, array $records = [], MergePolicy $policy = new MergePolicy()): array {
    $renderer = $this->renderer($scheme, $templates);
    $results = [];
    $produced = [];

    foreach ($files as $file) {
      $directory = $destinations[$file->module] ?? throw new \InvalidArgumentException(sprintf('No destination was given for module %s.', $file->module));
      $absolute = $directory . '/' . $file->path;
      $produced[$file->module][$file->path] = TRUE;
      $old = is_file($absolute) ? (string) file_get_contents($absolute) : NULL;

      if ($file->scaffold && $old !== NULL) {
        $results[] = new FileResult($file->module, $file->path, $absolute, FileResult::PRESERVED, $old, $old);
        continue;
      }

      $new = $this->render($renderer, $file);

      if ($file->scaffold) {
        $results[] = new FileResult($file->module, $file->path, $absolute, FileResult::CREATED, '', $new, MemberState::NEW);
        continue;
      }

      $merged = $this->fileMerger->merge($new, $old, $records[$file->module][$file->path] ?? NULL, $policy);
      $results[] = $this->result($file->module, $file->path, $absolute, $old, $merged, $this->record($new));
    }

    foreach ($records as $module => $module_records) {
      foreach ($module_records as $path => $record) {
        $absolute = ($destinations[$module] ?? '') . '/' . $path;

        if (isset($produced[$module][$path]) || !isset($destinations[$module]) || !is_file($absolute)) {
          continue;
        }

        $merged = $this->fileMerger->retire((string) file_get_contents($absolute), $record, $policy);
        $results[] = $this->result($module, $path, $absolute, (string) file_get_contents($absolute), $merged, $merged->content === NULL ? NULL : $record);
      }
    }

    return $results;
  }

  /**
   * Hashes a rendered file and its members for the manifest.
   *
   * @return array{hash: string, members: array<string, string>}
   *   The record.
   */
  public function record(string $content): array {
    return ['hash' => Members::hash($content), 'members' => $this->memberSplitter->split($content)?->hashes() ?? []];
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
   * Builds the result of 1 merged file.
   *
   * @param string $module
   *   The module.
   * @param string $path
   *   The path relative to the module directory.
   * @param string $absolute
   *   The path on disk.
   * @param string|null $old
   *   The content on disk, or NULL when the file is absent.
   * @param \Drupal\bundle_class_generator\Merge\Merged $merged
   *   The merge outcome.
   * @param array{hash: string, members: array<string, string>}|null $record
   *   The hashes to record, or NULL to record nothing.
   */
  protected function result(string $module, string $path, string $absolute, ?string $old, Merged $merged, ?array $record): FileResult {
    $status = match (TRUE) {
      $merged->content === NULL => $old === NULL ? FileResult::UNCHANGED : FileResult::DELETED,
      $old === NULL => FileResult::CREATED,
      $old === $merged->content => FileResult::UNCHANGED,
      default => FileResult::UPDATED,
    };

    return new FileResult($module, $path, $absolute, $status, $old ?? '', $merged->content ?? '', $merged->state, $merged->members, $merged->failures, $record);
  }

}
