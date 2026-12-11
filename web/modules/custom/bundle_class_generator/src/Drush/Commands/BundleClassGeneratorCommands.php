<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Drush\Commands;

use Drupal\bundle_class_generator\Registry\Field;
use Consolidation\OutputFormatters\StructuredData\RowsOfFields;
use Drupal\bundle_class_generator\Analysis\CoverageReport;
use Drupal\bundle_class_generator\Analysis\DiagramBuilder;
use Drupal\bundle_class_generator\Analysis\MigrationReport;
use Drupal\bundle_class_generator\Generator\FileResult;
use Drupal\bundle_class_generator\Manifest\Manifest;
use Drupal\bundle_class_generator\Merge\MemberState;
use Drupal\bundle_class_generator\Merge\MergePolicy;
use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\PlanRunner;
use Drupal\bundle_class_generator\Registry\RegistryFactory;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Drush commands that generate bundle classes and report on them.
 */
final class BundleClassGeneratorCommands extends DrushCommands {

  use AutowireTrait;

  /**
   * The exit code of a check that found out-of-date files.
   */
  public const int EXIT_OUTDATED = 2;

  public function __construct(
    protected readonly PlanRunner $planRunner,
    protected readonly RegistryFactory $registryFactory,
    protected readonly CoverageReport $coverageReport,
    protected readonly DiagramBuilder $diagramBuilder,
    protected readonly MigrationReport $migrationReport,
  ) {
    parent::__construct();
  }

  /**
   * List every field on every bundle, with types and shared-field groups.
   */
  #[CLI\Command(name: 'bundle-class-generator:fields', aliases: ['bcg:fields'])]
  #[CLI\Option(name: 'source', description: 'Where to read fields from: site (active configuration) or dir (field.storage and field.field YAML).')]
  #[CLI\Option(name: 'dir', description: 'Config directory to read when --source=dir.')]
  #[CLI\Option(name: 'entity-type', description: 'Limit to these entity types, comma separated.')]
  #[CLI\Option(name: 'bundle', description: 'Limit to these bundles, comma separated.')]
  #[CLI\Option(name: 'exclude', description: 'Skip these fields, comma separated. Accepts wildcards, such as field_n_metatags*.')]
  #[CLI\Option(name: 'groups', description: 'Add the shared-field groups: fields that sit on exactly the same set of bundles.')]
  #[CLI\FieldLabels(labels: [
    'entity_type' => 'Entity type',
    'bundle' => 'Bundle',
    'field' => 'Field',
    'label' => 'Label',
    'type' => 'Type',
    'cardinality' => 'Cardinality',
    'target' => 'Target',
    'bundles' => 'Bundles',
  ])]
  #[CLI\DefaultTableFields(fields: ['entity_type', 'bundle', 'field', 'label', 'type', 'cardinality', 'target'])]
  #[CLI\Usage(name: 'drush bcg:fields', description: 'All fields on the active site, as a table.')]
  #[CLI\Usage(name: 'drush bcg:fields --format=json', description: 'Full registry for tools and AI skills.')]
  #[CLI\Usage(name: 'drush bcg:fields --source=dir --dir=themes/contrib/civictheme/config/install', description: 'Read field config from a directory instead of the site.')]
  #[CLI\Usage(name: 'drush bcg:fields --entity-type=paragraph --groups', description: 'Only paragraph fields, with fields grouped by the exact bundles that carry them.')]
  public function fields(
    array $options = [
      'source' => 'site',
      'dir' => NULL,
      'entity-type' => NULL,
      'bundle' => NULL,
      'exclude' => NULL,
      'groups' => FALSE,
      'format' => 'table',
    ],
  ): RowsOfFields {
    $entity_types = $this->list($options['entity-type']) ?: ['block_content', 'media', 'node', 'paragraph'];
    $source = $options['source'] === Layer::SOURCE_DIR ? $this->registryFactory->directorySource((string) $options['dir']) : $this->registryFactory->siteSource();
    $registry = $source->read($entity_types);
    $bundles = $this->list($options['bundle']);
    $layer = new Layer('x', 'x', Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, [], exclude: $this->list($options['exclude']));
    $rows = [];

    foreach ($registry->bundles() as $bundle) {
      if ($bundles !== [] && !in_array($bundle->name, $bundles, TRUE)) {
        continue;
      }

      foreach ($bundle->fields as $field_name) {
        $field = $registry->field($bundle->entityType, $field_name);

        if (!$field instanceof Field || $layer->excludes($field_name)) {
          continue;
        }

        $rows[] = [
          'entity_type' => $bundle->entityType,
          'bundle' => $bundle->name,
          'field' => $field_name,
          'label' => $field->label,
          'type' => $field->type,
          'cardinality' => $field->cardinality,
          'target' => (string) $field->targetType,
          'bundles' => implode(',', $field->bundles),
        ];
      }
    }

    if ($options['groups']) {
      foreach ($registry->groups() as $group) {
        $fields = array_filter($group['fields'], static fn(string $field_name): bool => !$layer->excludes($field_name));

        if ($fields === [] || ($bundles !== [] && array_intersect($bundles, $group['bundles']) === [])) {
          continue;
        }

        $rows[] = [
          'entity_type' => $group['entity_type'],
          'bundle' => '(group)',
          'field' => implode(',', $fields),
          'label' => '',
          'type' => '',
          'cardinality' => '',
          'target' => '',
          'bundles' => implode(',', $group['bundles']),
        ];
      }
    }

    return new RowsOfFields($rows);
  }

  /**
   * Write a module's manifest from the bundle class hierarchy it contains.
   */
  #[CLI\Command(name: 'bundle-class-generator:export', aliases: ['bcg:export'])]
  #[CLI\Argument(name: 'module', description: 'The module that owns the generated code.')]
  #[CLI\Option(name: 'source-dir', description: 'Read fields from this config directory, relative to the Drupal root, instead of the active site.')]
  #[CLI\Option(name: 'entity-types', description: 'The entity types, comma separated, in the order the generated docblocks list them. Defaults to the entity types the code holds, sorted.')]
  #[CLI\Option(name: 'exclude', description: 'Fields that get no accessor, comma separated. Accepts wildcards.')]
  #[CLI\Option(name: 'manual', description: 'Concepts whose interface and traits are written by hand, comma separated.')]
  #[CLI\Option(name: 'force', description: 'Replace the manifest the module already has. Settings not given as options are kept from it.')]
  #[CLI\Usage(name: 'drush bcg:export ct_entity --source-dir=themes/contrib/civictheme/config/install --manual=Image', description: 'Create the manifest of an upstream layer whose fields come from a theme.')]
  #[CLI\Usage(name: 'drush bcg:export do_entity --exclude=field_n_metatags', description: 'Create the manifest of the site layer.')]
  #[CLI\Usage(name: 'drush bcg:export do_entity --force', description: "Rebuild a manifest from the code, keeping the manifest's settings.")]
  public function export(
    string $module,
    array $options = [
      'source-dir' => NULL,
      'entity-types' => NULL,
      'exclude' => NULL,
      'manual' => NULL,
      'force' => FALSE,
    ],
  ): int {
    try {
      $previous = $this->planRunner->manifests()[$module]->plan ?? [];
      $settings = [
        'namespace' => $previous['namespace'] ?? NULL,
        'source_dir' => $options['source-dir'] ?? $previous['source_dir'] ?? NULL,
        'entity_types' => $this->list($options['entity-types']) ?: array_keys(is_array($previous['entity_types'] ?? NULL) ? $previous['entity_types'] : []),
        'exclude' => $options['exclude'] === NULL ? ($previous['exclude'] ?? []) : $this->list($options['exclude']),
        'manual' => $options['manual'] === NULL ? ($previous['manual'] ?? []) : $this->list($options['manual']),
      ];
      $result = $this->planRunner->export($module, $settings, (bool) $options['force']);
      $this->planRunner->generator()->apply([$result]);
    }
    catch (PlanException $exception) {
      return $this->failure($exception->errors);
    }
    catch (IOException $exception) {
      return $this->failure([$exception->getMessage()]);
    }

    $this->output()->writeln(sprintf('%s %s/%s.', ucfirst($result->status), $module, $result->path));

    return self::EXIT_SUCCESS;
  }

  /**
   * Check every manifest and its plan against the fields, writing nothing.
   */
  #[CLI\Command(name: 'bundle-class-generator:validate', aliases: ['bcg:validate'])]
  #[CLI\Option(name: 'format', description: 'Output format: table or json.')]
  #[CLI\Argument(name: 'modules', description: 'Validate only the chains of layers holding these modules, comma separated.')]
  #[CLI\Usage(name: 'drush bcg:validate', description: 'Validate the manifests and the plan of each chain of layers.')]
  #[CLI\Usage(name: 'drush bcg:validate do_entity', description: 'Validate the chain holding do_entity.')]
  public function validate(string $modules = '', array $options = ['format' => 'table']): int {
    $errors = [];

    try {
      $selected = [];

      foreach ($this->planRunner->plans($this->list($modules)) as $plan) {
        $this->planRunner->resolve($plan);
        $selected = [...$selected, ...array_map(static fn(Layer $layer): string => $layer->module, $plan->layers)];
      }

      foreach (array_intersect($this->planRunner->untrusted(), $selected) as $module) {
        $errors[] = sprintf('The files section of %s/%s does not match its checksum. Generation falls back to comparing renders, and the next run rewrites the record.', $module, Manifest::FILENAME);
      }
    }
    catch (PlanException $exception) {
      $errors = $exception->errors;
    }

    if ($options['format'] === 'json') {
      $this->output()->writeln((string) json_encode(['valid' => $errors === [], 'errors' => $errors], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

      return $errors === [] ? self::EXIT_SUCCESS : self::EXIT_FAILURE;
    }

    if ($errors !== []) {
      return $this->failure($errors);
    }

    $this->output()->writeln('The plan is valid.');

    return self::EXIT_SUCCESS;
  }

  /**
   * Generate interfaces, traits and bundle classes from the manifests.
   */
  #[CLI\Command(name: 'bundle-class-generator:generate', aliases: ['bcg:generate'])]
  #[CLI\Argument(name: 'modules', description: 'Generate only these layers, comma separated. Every layer of their chains is still validated.')]
  #[CLI\Option(name: 'modified', description: 'For generated code edited by hand: keep, overwrite or fail.')]
  #[CLI\Option(name: 'missing', description: 'For generated code deleted by hand: restore or keep-deleted.')]
  #[CLI\Option(name: 'obsolete', description: 'For unedited generated code the plan no longer produces: delete or keep.')]
  #[CLI\Option(name: 'dry-run', description: 'Render and merge, but write nothing.')]
  #[CLI\Option(name: 'diff', description: 'With --dry-run or --check, print a unified diff of each changed file.')]
  #[CLI\Option(name: 'check', description: 'Write nothing, and exit with code 2 when a file or manifest would change.')]
  #[CLI\Option(name: 'destination', description: "Write into this directory, 1 subdirectory per module, instead of the modules' paths. The plans still come from the modules' manifests, but their records are neither read nor updated.")]
  #[CLI\Option(name: 'templates', description: "Look up templates in this directory first, then fall back to the module's own templates.")]
  #[CLI\Option(name: 'no-tests', description: 'Skip the generated accessor test.')]
  #[CLI\Usage(name: 'drush bcg:generate', description: 'Generate every layer, upstream first, keeping edits to generated code.')]
  #[CLI\Usage(name: 'drush bcg:generate do_entity', description: 'Generate 1 layer only.')]
  #[CLI\Usage(name: 'drush bcg:generate --dry-run --diff', description: 'Show what would change without writing.')]
  #[CLI\Usage(name: 'drush bcg:generate --modified=fail', description: 'Stop when generated code was edited by hand.')]
  #[CLI\Usage(name: 'drush bcg:generate --modified=overwrite', description: 'Replace edited generated code with the new render.')]
  public function generate(
    string $modules = '',
    array $options = [
      'modified' => MergePolicy::KEEP,
      'missing' => MergePolicy::RESTORE,
      'obsolete' => MergePolicy::DELETE,
      'dry-run' => FALSE,
      'diff' => FALSE,
      'check' => FALSE,
      'destination' => NULL,
      'templates' => NULL,
      'no-tests' => FALSE,
    ],
  ): int {
    try {
      $policy = new MergePolicy((string) $options['modified'], (string) $options['missing'], (string) $options['obsolete']);
      $results = $this->planRunner->compare($this->list($modules), $options['destination'], $options['templates'], !$options['no-tests'], $policy);
    }
    catch (PlanException | \InvalidArgumentException $exception) {
      return $this->failure($exception instanceof PlanException ? $exception->errors : [$exception->getMessage()]);
    }

    $this->warnUntrusted();
    $failures = [];

    foreach ($results as $result) {
      foreach ($result->failures as $failure) {
        $failures[] = sprintf('%s/%s: %s.', $result->module, $result->path, $failure);
      }
    }

    if ($failures !== []) {
      $failures[] = 'Generated code was edited by hand, so nothing was written. Run "drush bcg:status" to see each edit.';

      return $this->failure($failures);
    }

    $changes = array_values(array_filter($results, static fn(FileResult $result): bool => $result->isChange()));
    $preview = $options['dry-run'] || $options['check'];

    foreach ($results as $result) {
      if (!$result->isChange() && $result->members === []) {
        continue;
      }

      $this->output()->writeln(sprintf('%s %s/%s', $result->isChange() ? $result->status : 'kept', $result->module, $result->path));

      foreach ($result->members as $key => $state) {
        if (!in_array($state, [MemberState::STALE, MemberState::NEW], TRUE)) {
          $this->output()->writeln(sprintf('  %s %s', $state, $key));
        }
      }

      if ($options['diff'] && $preview && $result->isChange()) {
        $this->output()->write($this->planRunner->generator()->diff($result));
      }
    }

    if ($options['check']) {
      $this->output()->writeln($changes === [] ? sprintf('All %d files are current.', count($results)) : sprintf('%d of %d files are out of date. Regenerate them.', count($changes), count($results)));

      return $changes === [] ? self::EXIT_SUCCESS : self::EXIT_OUTDATED;
    }

    if (!$options['dry-run']) {
      try {
        $this->planRunner->generator()->apply($changes);
      }
      catch (IOException $exception) {
        return $this->failure([$exception->getMessage()]);
      }
    }

    $this->output()->writeln(sprintf('%s %d of %d files.', $options['dry-run'] ? 'Would change' : 'Changed', count($changes), count($results)));

    return self::EXIT_SUCCESS;
  }

  /**
   * List the generated files and members that differ from the new render.
   */
  #[CLI\Command(name: 'bundle-class-generator:status', aliases: ['bcg:status'])]
  #[CLI\Argument(name: 'modules', description: 'Limit to these layers, comma separated.')]
  #[CLI\Option(name: 'all', description: 'List current files too.')]
  #[CLI\FieldLabels(labels: [
    'module' => 'Module',
    'path' => 'Path',
    'state' => 'File',
    'member' => 'Member',
    'member_state' => 'State',
  ])]
  #[CLI\Usage(name: 'drush bcg:status', description: 'Every edited, custom, missing, stale or obsolete file and member.')]
  #[CLI\Usage(name: 'drush bcg:status do_entity --format=json', description: 'The site layer only, for tools and AI skills.')]
  public function status(string $modules = '', array $options = ['all' => FALSE, 'format' => 'table']): RowsOfFields {
    try {
      $results = $this->planRunner->compare($this->list($modules));
    }
    catch (PlanException $exception) {
      throw new \RuntimeException(implode("\n", $exception->errors), 0, $exception);
    }

    $this->warnUntrusted();
    $rows = [];

    foreach ($results as $result) {
      $state = $result->status === FileResult::PRESERVED ? 'scaffold' : $result->state;
      $base = ['module' => $result->module, 'path' => $result->path, 'state' => $state];

      if ($result->path === Manifest::FILENAME || ($result->state === MemberState::CURRENT && !$options['all'])) {
        continue;
      }

      foreach ($result->members ?: ['' => ''] as $key => $state) {
        $rows[] = $base + ['member' => (string) $key, 'member_state' => $state];
      }
    }

    return new RowsOfFields($rows);
  }

  /**
   * List the hierarchy schemes available to plans.
   */
  #[CLI\Command(name: 'bundle-class-generator:schemes', aliases: ['bcg:schemes'])]
  #[CLI\Usage(name: 'drush bcg:schemes', description: 'List the schemes.')]
  public function schemes(): int {
    foreach ($this->planRunner->schemes() as $id => $scheme) {
      $this->output()->writeln(sprintf('%s  %s', $id, $scheme->description()));
    }

    return self::EXIT_SUCCESS;
  }

  /**
   * Report which module covers each field on each bundle.
   */
  #[CLI\Command(name: 'bundle-class-generator:coverage', aliases: ['bcg:coverage'])]
  #[CLI\Option(name: 'source', description: 'Fields to check against: site or dir.')]
  #[CLI\Option(name: 'dir', description: 'Config directory when --source=dir.')]
  #[CLI\Option(name: 'module', description: 'Limit the per-module section to these modules, comma separated. The combined section always covers every module.')]
  #[CLI\Option(name: 'entity-type', description: 'Limit to these entity types, comma separated.')]
  #[CLI\Option(name: 'bundle', description: 'Limit to these bundles, comma separated.')]
  #[CLI\Option(name: 'exclude', description: 'Fields that need no accessor, comma separated. Accepts wildcards. Adds to the exclusions in the manifests.')]
  #[CLI\Option(name: 'show', description: 'Rows to show: all, covered, uncovered or stale.')]
  #[CLI\Option(name: 'check', description: 'Exit non-zero on any uncovered field, or on a stale accessor in a module listed in --site-modules.')]
  #[CLI\Option(name: 'site-modules', description: 'Modules whose stale accessors are errors rather than warnings, comma separated.')]
  #[CLI\Option(name: 'format', description: 'Output format: table, json or markdown.')]
  #[CLI\Usage(name: 'drush bcg:coverage', description: 'Per-module coverage, then combined coverage per bundle.')]
  #[CLI\Usage(name: 'drush bcg:coverage --check --site-modules=do_entity', description: 'Fail on uncovered fields or stale accessors in the site layer.')]
  #[CLI\Usage(name: 'drush bcg:coverage --module=do_entity --show=uncovered', description: 'Only gaps in fields the site layer should cover.')]
  public function coverage(
    array $options = [
      'source' => 'site',
      'dir' => NULL,
      'module' => NULL,
      'entity-type' => NULL,
      'bundle' => NULL,
      'exclude' => NULL,
      'show' => 'all',
      'check' => FALSE,
      'site-modules' => NULL,
      'format' => 'table',
    ],
  ): int {
    $entity_types = $this->list($options['entity-type']) ?: ['block_content', 'media', 'node', 'paragraph'];
    $source = $options['source'] === Layer::SOURCE_DIR ? $this->registryFactory->directorySource((string) $options['dir']) : $this->registryFactory->siteSource();
    $report = $this->coverageReport->build($source->read($entity_types), $this->list($options['bundle']), $this->list($options['exclude']), $this->list($options['site-modules']));
    $this->output()->write($this->coverageReport->render($report, (string) $options['format'], $this->list($options['module']), (string) $options['show']));

    return $options['check'] && $report->failures() !== [] ? self::EXIT_FAILURE : self::EXIT_SUCCESS;
  }

  /**
   * Draw the bundle class, interface and trait hierarchy.
   */
  #[CLI\Command(name: 'bundle-class-generator:diagram', aliases: ['bcg:diagram'])]
  #[CLI\Option(name: 'format', description: 'ascii or mermaid.')]
  #[CLI\Option(name: 'entity-type', description: 'Limit to these entity types, comma separated.')]
  #[CLI\Option(name: 'bundle', description: 'Limit to these bundles, comma separated.')]
  #[CLI\Option(name: 'module', description: 'Limit to classes, interfaces and traits these modules declare, comma separated.')]
  #[CLI\Option(name: 'methods', description: "List each class's methods, grouped by the trait or class that declares them.")]
  #[CLI\Option(name: 'output', description: 'Write the diagram to this file instead of printing it.')]
  #[CLI\Usage(name: 'drush bcg:diagram', description: 'Every bundle class as an ASCII tree.')]
  #[CLI\Usage(name: 'drush bcg:diagram --format=mermaid --entity-type=node --output=docs/bundle-classes.mmd', description: 'A Mermaid class diagram of node classes for the docs.')]
  #[CLI\Usage(name: 'drush bcg:diagram --bundle=project --methods', description: '1 class with its interfaces, traits and every method.')]
  public function diagram(
    array $options = [
      'format' => 'ascii',
      'entity-type' => NULL,
      'bundle' => NULL,
      'module' => NULL,
      'methods' => FALSE,
      'output' => NULL,
    ],
  ): int {
    $entity_types = $this->list($options['entity-type']) ?: ['block_content', 'media', 'node', 'paragraph'];
    $diagram = $this->diagramBuilder->render($entity_types, $this->list($options['bundle']), $this->list($options['module']), (bool) $options['methods'], (string) $options['format']);

    if ($options['output'] === NULL) {
      $this->output()->write($diagram);

      return self::EXIT_SUCCESS;
    }

    return $this->writeFile((string) $options['output'], $diagram);
  }

  /**
   * Compare existing bundle classes with the generated ones before a cut-over.
   */
  #[CLI\Command(name: 'bundle-class-generator:migration-report', aliases: ['bcg:migration'])]
  #[CLI\Argument(name: 'module', description: 'The module holding the generated classes.')]
  #[CLI\Option(name: 'entity-type', description: 'Limit to these entity types, comma separated.')]
  #[CLI\Option(name: 'bundle', description: 'Limit to these bundles, comma separated.')]
  #[CLI\Option(name: 'format', description: 'Output format: table, json or markdown.')]
  #[CLI\Usage(name: 'drush bcg:migration ct_entity', description: 'Every bundle where an existing class still wins over ct_entity.')]
  #[CLI\Usage(name: 'drush bcg:migration ct_entity --bundle=page --format=markdown', description: 'The cut-over checklist for 1 bundle.')]
  public function migrationReport(
    string $module,
    array $options = [
      'entity-type' => NULL,
      'bundle' => NULL,
      'format' => 'table',
    ],
  ): int {
    try {
      $entries = $this->migrationReport->build($module, $this->list($options['entity-type']), $this->list($options['bundle']));
    }
    catch (PlanException | \InvalidArgumentException $exception) {
      return $this->failure($exception instanceof PlanException ? $exception->errors : [$exception->getMessage()]);
    }

    $this->output()->write($this->migrationReport->render($entries, (string) $options['format']));

    return self::EXIT_SUCCESS;
  }

  /**
   * Writes a file, creating its directory, and reports the outcome.
   */
  protected function writeFile(string $file, string $content): int {
    try {
      new Filesystem()->dumpFile($file, $content);
    }
    catch (IOException $exception) {
      return $this->failure([$exception->getMessage()]);
    }

    $this->output()->writeln(sprintf('Wrote %s.', $file));

    return self::EXIT_SUCCESS;
  }

  /**
   * Warns about manifests whose record no longer matches its checksum.
   */
  protected function warnUntrusted(): void {
    foreach ($this->planRunner->untrusted() as $module) {
      $this->stderr()->writeln(sprintf('[warning] The record in %s/%s does not match its checksum, so files were compared with fresh renders.', $module, Manifest::FILENAME));
    }
  }

  /**
   * Prints errors and returns the failure exit code.
   *
   * @param list<string> $errors
   *   The errors.
   */
  protected function failure(array $errors): int {
    foreach ($errors as $error) {
      $this->output()->writeln('[error] ' . $error);
    }

    return self::EXIT_FAILURE;
  }

  /**
   * Splits a comma-separated option value.
   *
   * @return list<string>
   *   The trimmed, non-empty items.
   */
  protected function list(mixed $value): array {
    return is_string($value) ? array_values(array_filter(array_map(trim(...), explode(',', $value)), static fn(string $item): bool => $item !== '')) : [];
  }

}
