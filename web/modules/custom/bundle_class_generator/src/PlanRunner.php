<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator;

use Drupal\bundle_class_generator\Generator\FileResult;
use Drupal\bundle_class_generator\Generator\Generator;
use Drupal\bundle_class_generator\Manifest\Manifest;
use Drupal\bundle_class_generator\Manifest\ManifestRepository;
use Drupal\bundle_class_generator\Merge\MergePolicy;
use Drupal\bundle_class_generator\Plan\Plan;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Plan\PlanExporter;
use Drupal\bundle_class_generator\Plan\PlanResolver;
use Drupal\bundle_class_generator\Registry\RegistryFactory;
use Drupal\bundle_class_generator\Scheme\ConceptTraitScheme;
use Drupal\bundle_class_generator\Scheme\GeneratedFile;
use Drupal\bundle_class_generator\Scheme\HierarchySchemeInterface;
use Drupal\Core\Extension\ModuleExtensionList;

/**
 * Runs the plans in the manifests through the scheme and the generator.
 */
final readonly class PlanRunner {

  public function __construct(
    protected ModuleExtensionList $moduleExtensionList,
    protected RegistryFactory $registryFactory,
    protected PlanExporter $planExporter,
    protected Generator $generator,
    protected ConceptTraitScheme $conceptTraitScheme,
    protected ManifestRepository $manifestRepository,
    protected string $root,
  ) {}

  /**
   * Lists the schemes plans can name.
   *
   * @return array<string, \Drupal\bundle_class_generator\Scheme\HierarchySchemeInterface>
   *   The schemes, keyed by ID.
   */
  public function schemes(): array {
    return [$this->conceptTraitScheme->id() => $this->conceptTraitScheme];
  }

  /**
   * Gets the scheme a plan names.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When no scheme has that ID.
   */
  public function scheme(Plan $plan): HierarchySchemeInterface {
    return $this->schemes()[$plan->scheme] ?? throw new PlanException([sprintf('The plan names scheme "%s". Available schemes: %s.', $plan->scheme, implode(', ', array_keys($this->schemes())))]);
  }

  /**
   * Reads the manifests of every layer, upstream first.
   *
   * @return array<string, \Drupal\bundle_class_generator\Manifest\Manifest>
   *   The manifests, keyed by module.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When a manifest is invalid or a chain has no single order.
   */
  public function manifests(): array {
    return $this->manifestRepository->load();
  }

  /**
   * Builds the plan of each chain of layers.
   *
   * @param list<string> $modules
   *   Keep only the chains holding these modules, or an empty list for all.
   *
   * @return list<\Drupal\bundle_class_generator\Plan\Plan>
   *   The plans.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When there is no manifest, a module has none, or the manifests are
   *   invalid.
   */
  public function plans(array $modules = []): array {
    foreach (array_diff($modules, array_keys($this->manifests())) as $module) {
      throw new PlanException([sprintf('Module %s has no %s.', $module, Manifest::FILENAME)]);
    }

    $chains = array_values(array_filter($this->manifestRepository->chains(), static fn(array $chain): bool => $modules === [] || array_intersect($modules, array_keys($chain)) !== []));

    if ($chains === []) {
      throw new PlanException([sprintf('No module has a %s. Run "drush bcg:export MODULE" to create one.', Manifest::FILENAME)]);
    }

    return array_map($this->manifestRepository->plan(...), $chains);
  }

  /**
   * Resolves a plan against the fields of its sources.
   *
   * @return list<\Drupal\bundle_class_generator\Plan\ResolvedLayer>
   *   The resolved layers.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the plan and the fields disagree.
   */
  public function resolve(Plan $plan): array {
    $this->scheme($plan);

    try {
      $registries = $this->registryFactory->forPlan($plan);
    }
    catch (\RuntimeException | \InvalidArgumentException $exception) {
      throw new PlanException([$exception->getMessage()]);
    }

    return new PlanResolver()->resolve($plan, $registries);
  }

  /**
   * Rebuilds the plan of 1 module from its code and renders its manifest.
   *
   * The record lists the hashes of a fresh render, so code that differs from
   * the render shows as modified until it is regenerated.
   *
   * @param string $module
   *   The module.
   * @param array<string, mixed> $settings
   *   Layer settings the code cannot show: 'source_dir', 'entity_types' and
   *   'exclude'.
   * @param bool $force
   *   Whether to replace a manifest the module already has.
   *
   * @return \Drupal\bundle_class_generator\Generator\FileResult
   *   The manifest file, ready to apply.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the module has a manifest and $force is not set, or when the code
   *   holds no valid plan.
   */
  public function export(string $module, array $settings, bool $force = FALSE): FileResult {
    if (!$this->moduleExtensionList->exists($module)) {
      throw new PlanException([sprintf('Module %s does not exist.', $module)]);
    }

    $manifests = $this->manifests();
    $previous = $manifests[$module] ?? NULL;

    if ($previous instanceof Manifest && !$force) {
      throw new PlanException([sprintf('Module %s already has a %s. Edit its plan section, or add --force to rebuild it from the code.', $module, Manifest::FILENAME)]);
    }

    $directory = $this->modulePath($module);
    $layer = $this->planExporter->layer($module, $directory, $settings);
    $layer_module = $layer['module'];
    unset($layer['module']);
    $manifests[$module] = new Manifest((string) $layer_module, $directory, ['scheme' => ConceptTraitScheme::ID] + $layer);
    $chain = [];

    foreach ($this->manifestRepository->arrange($manifests) as $candidate) {
      $chain = isset($candidate[$module]) ? $candidate : $chain;
    }

    $plan = $this->manifestRepository->plan($chain);
    $scheme = $this->scheme($plan);
    $files = array_values(array_filter($scheme->files($this->resolve($plan)), static fn(GeneratedFile $file): bool => $file->module === $module));
    $records = [];

    foreach ($this->generator->compare($scheme, $files, [$module => $directory]) as $result) {
      if ($result->record !== NULL) {
        $records[$result->path] = $result->record;
      }
    }

    return $this->manifestResult($this->manifestRepository->build($module, $directory, $plan, $records, $previous));
  }

  /**
   * Renders the plan and merges every file with the file on disk.
   *
   * @param list<string> $modules
   *   The modules to render, or an empty list for every layer.
   * @param string|null $destination
   *   A directory holding 1 subdirectory per module, used instead of the
   *   module directories. No record is read or written.
   * @param string|null $templates
   *   A directory whose templates take precedence.
   * @param bool $tests
   *   Whether to render the generated accessor tests.
   * @param \Drupal\bundle_class_generator\Merge\MergePolicy $policy
   *   What to do with edited, deleted and obsolete code.
   *
   * @return list<\Drupal\bundle_class_generator\Generator\FileResult>
   *   The results, with each module's manifest after its files.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the manifests or the plan are invalid.
   */
  public function compare(array $modules = [], ?string $destination = NULL, ?string $templates = NULL, bool $tests = TRUE, MergePolicy $policy = new MergePolicy()): array {
    $manifests = $this->manifests();

    if ($manifests === []) {
      throw new PlanException([sprintf('No module has a %s. Run "drush bcg:export MODULE" to create one.', Manifest::FILENAME)]);
    }

    $modules = $modules === [] ? array_keys($manifests) : $modules;

    foreach (array_diff($modules, array_keys($manifests)) as $module) {
      throw new PlanException([sprintf('Module %s has no %s.', $module, Manifest::FILENAME)]);
    }

    $results = [];

    foreach ($this->manifestRepository->chains() as $chain) {
      $targets = array_values(array_intersect(array_keys($chain), $modules));

      if ($targets !== []) {
        array_push($results, ...$this->compareChain($chain, $targets, $destination, $templates, $tests, $policy));
      }
    }

    return $results;
  }

  /**
   * Renders 1 chain of layers and merges the files of some of its modules.
   *
   * @param array<string, \Drupal\bundle_class_generator\Manifest\Manifest> $chain
   *   The manifests of the chain, upstream first.
   * @param list<string> $modules
   *   The modules of the chain to render.
   * @param string|null $destination
   *   A directory holding 1 subdirectory per module, or NULL.
   * @param string|null $templates
   *   A directory whose templates take precedence.
   * @param bool $tests
   *   Whether to render the generated accessor tests.
   * @param \Drupal\bundle_class_generator\Merge\MergePolicy $policy
   *   What to do with edited, deleted and obsolete code.
   *
   * @return list<\Drupal\bundle_class_generator\Generator\FileResult>
   *   The results, with each module's manifest after its files.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the plan is invalid.
   */
  protected function compareChain(array $chain, array $modules, ?string $destination, ?string $templates, bool $tests, MergePolicy $policy): array {
    $plan = $this->manifestRepository->plan($chain);
    $scheme = $this->scheme($plan);
    $is_test = static fn(string $path): bool => str_starts_with($path, 'tests/');
    $files = array_values(array_filter($scheme->files($this->resolve($plan)), static fn(GeneratedFile $file): bool => in_array($file->module, $modules, TRUE) && ($tests || !$is_test($file->path))));
    $destinations = [];
    $records = [];
    $kept = [];

    foreach ($modules as $module) {
      $destinations[$module] = $destination === NULL ? $chain[$module]->directory : $destination . '/' . $module;
      $records[$module] = $destination === NULL ? $chain[$module]->records() : [];

      // Skipped tests are neither rendered nor retired, so their records stay.
      if (!$tests) {
        $kept[$module] = array_filter($records[$module], $is_test, ARRAY_FILTER_USE_KEY);
        $records[$module] = array_diff_key($records[$module], $kept[$module]);
      }
    }

    $results = $this->generator->compare($scheme, $files, $destinations, $templates, $records, $policy);

    if ($destination !== NULL) {
      return $results;
    }

    foreach ($modules as $module) {
      $record = $kept[$module] ?? [];

      foreach ($results as $result) {
        if ($result->module === $module && $result->record !== NULL) {
          $record[$result->path] = $result->record;
        }
      }

      $results[] = $this->manifestResult($this->manifestRepository->build($module, $chain[$module]->directory, $plan, $record, $chain[$module]));
    }

    return $results;
  }

  /**
   * Lists the manifests whose record no longer matches its checksum.
   *
   * @return list<string>
   *   The modules.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When a manifest is invalid.
   */
  public function untrusted(): array {
    return array_keys(array_filter($this->manifests(), static fn(Manifest $manifest): bool => !$manifest->trusted));
  }

  /**
   * Gets the generator.
   */
  public function generator(): Generator {
    return $this->generator;
  }

  /**
   * Gets the absolute directory of a module.
   */
  public function modulePath(string $module): string {
    return $this->root . '/' . $this->moduleExtensionList->getPath($module);
  }

  /**
   * Compares a manifest with the file on disk.
   */
  protected function manifestResult(Manifest $manifest): FileResult {
    $new = $this->manifestRepository->encode($manifest);
    $old = is_file($manifest->path()) ? (string) file_get_contents($manifest->path()) : NULL;
    $status = match (TRUE) {
      $old === NULL => FileResult::CREATED,
      $old === $new => FileResult::UNCHANGED,
      default => FileResult::UPDATED,
    };

    return new FileResult($manifest->module, Manifest::FILENAME, $manifest->path(), $status, $old ?? '', $new);
  }

}
