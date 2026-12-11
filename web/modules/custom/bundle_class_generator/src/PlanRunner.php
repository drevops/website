<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator;

use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Generator\FileResult;
use Drupal\bundle_class_generator\Generator\Generator;
use Drupal\bundle_class_generator\Plan\Plan;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Plan\PlanExporter;
use Drupal\bundle_class_generator\Plan\PlanLoader;
use Drupal\bundle_class_generator\Plan\PlanResolver;
use Drupal\bundle_class_generator\Registry\RegistryFactory;
use Drupal\bundle_class_generator\Scheme\ConceptTraitScheme;
use Drupal\bundle_class_generator\Scheme\GeneratedFile;
use Drupal\bundle_class_generator\Scheme\HierarchySchemeInterface;
use Drupal\Core\Extension\ModuleExtensionList;

/**
 * Runs a plan through resolution, the scheme and the generator.
 */
final readonly class PlanRunner {

  public function __construct(
    protected ModuleExtensionList $moduleExtensionList,
    protected RegistryFactory $registryFactory,
    protected PlanLoader $planLoader,
    protected PlanExporter $planExporter,
    protected Generator $generator,
    protected ConceptTraitScheme $conceptTraitScheme,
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
   * Reads a plan file.
   */
  public function load(string $file): Plan {
    return $this->planLoader->load($file);
  }

  /**
   * Rebuilds a plan from the generated code of some modules.
   *
   * @param list<string> $modules
   *   The modules, from upstream to site.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When a module is missing, has no layer settings or no generated code.
   */
  public function export(array $modules): Plan {
    $layers = [];

    foreach ($modules as $module) {
      if (!$this->moduleExtensionList->exists($module)) {
        throw new PlanException([sprintf('Module %s does not exist.', $module)]);
      }

      $info = $this->moduleExtensionList->getExtensionInfo($module);
      $layers[$module] = ['path' => $this->modulePath($module), 'info' => $info];
    }

    return $this->planExporter->export($layers);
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
   * Renders a plan and compares every file with the file on disk.
   *
   * @param \Drupal\bundle_class_generator\Plan\Plan $plan
   *   The plan.
   * @param list<string> $layers
   *   The modules to render, or an empty list for every layer.
   * @param string|null $destination
   *   A directory holding 1 subdirectory per module, used instead of the
   *   module directories.
   * @param string|null $templates
   *   A directory whose templates take precedence.
   * @param bool $prune
   *   Whether to report generated files the plan no longer produces.
   * @param bool $tests
   *   Whether to render the generated accessor tests.
   *
   * @return list<\Drupal\bundle_class_generator\Generator\FileResult>
   *   The results.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the plan is invalid.
   */
  public function compare(Plan $plan, array $layers = [], ?string $destination = NULL, ?string $templates = NULL, bool $prune = FALSE, bool $tests = TRUE): array {
    $resolved = $this->resolve($plan);
    $scheme = $this->scheme($plan);
    $modules = $layers === [] ? array_map(static fn(Layer $layer): string => $layer->module, $plan->layers) : $layers;

    foreach (array_diff($modules, array_map(static fn(Layer $layer): string => $layer->module, $plan->layers)) as $module) {
      throw new PlanException([sprintf('The plan has no layer for module %s.', $module)]);
    }

    $files = array_values(array_filter($scheme->files($resolved), static fn(GeneratedFile $file): bool => in_array($file->module, $modules, TRUE) && ($tests || !str_starts_with($file->path, 'tests/'))));
    $destinations = [];

    foreach ($modules as $module) {
      $destinations[$module] = $destination === NULL ? $this->modulePath($module) : $destination . '/' . $module;
    }

    $results = $this->generator->compare($scheme, $files, $destinations, $templates, $prune);

    // With tests skipped, pruning keeps the tests the plan still produces.
    return $tests ? $results : array_values(array_filter($results, static fn(FileResult $result): bool => $result->status !== FileResult::DELETED || !str_starts_with($result->path, 'tests/')));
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

}
