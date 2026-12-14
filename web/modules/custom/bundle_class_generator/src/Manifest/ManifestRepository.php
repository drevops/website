<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Manifest;

use Drupal\bundle_class_generator\Plan\Plan;
use Drupal\bundle_class_generator\Plan\PlanException;
use Drupal\bundle_class_generator\Plan\PlanLoader;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Serialization\Exception\InvalidDataTypeException;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Extension\ModuleExtensionList;

/**
 * Finds, reads and writes the manifests of every module in the project.
 *
 * Every module holding a manifest is 1 layer. Layers whose modules depend on
 * each other form 1 chain, ordered by those dependencies, so each layer must
 * depend on the layer below it. Unrelated chains are planned separately.
 */
final class ManifestRepository {

  /**
   * The manifests already read, keyed by module.
   *
   * @var array<string, \Drupal\bundle_class_generator\Manifest\Manifest>|null
   */
  protected ?array $manifests = NULL;

  /**
   * The chains of the manifests already read.
   *
   * @var list<array<string, \Drupal\bundle_class_generator\Manifest\Manifest>>
   */
  protected array $chains = [];

  public function __construct(
    protected readonly ModuleExtensionList $moduleExtensionList,
    protected readonly string $root,
    protected readonly TimeInterface $time,
    protected readonly PlanLoader $planLoader = new PlanLoader(),
  ) {}

  /**
   * Reads every manifest, chain by chain, upstream layer first.
   *
   * @return array<string, \Drupal\bundle_class_generator\Manifest\Manifest>
   *   The manifests, keyed by module.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When a manifest is invalid or a chain has no single order.
   */
  public function load(): array {
    if ($this->manifests !== NULL) {
      return $this->manifests;
    }

    $manifests = [];
    $errors = [];

    foreach ($this->moduleExtensionList->getList() as $name => $extension) {
      $directory = $this->root . '/' . $extension->getPath();

      if (!is_file($directory . '/' . Manifest::FILENAME)) {
        continue;
      }

      try {
        $manifests[(string) $name] = $this->decode((string) $name, $directory, (string) file_get_contents($directory . '/' . Manifest::FILENAME));
      }
      catch (PlanException $exception) {
        array_push($errors, ...$exception->errors);
      }
    }

    if ($errors !== []) {
      throw new PlanException($errors);
    }

    $this->chains = $this->arrange($manifests);
    $this->manifests = array_merge([], ...$this->chains);

    return $this->manifests;
  }

  /**
   * Reads every manifest, split into chains of layers.
   *
   * @return list<array<string, \Drupal\bundle_class_generator\Manifest\Manifest>>
   *   The chains, each keyed by module, upstream first.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When a manifest is invalid or a chain has no single order.
   */
  public function chains(): array {
    $this->load();

    return $this->chains;
  }

  /**
   * Splits manifests into chains by their modules' dependencies.
   *
   * @param array<string, \Drupal\bundle_class_generator\Manifest\Manifest> $manifests
   *   The manifests, keyed by module.
   *
   * @return list<array<string, \Drupal\bundle_class_generator\Manifest\Manifest>>
   *   The chains, each keyed by module, upstream first.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When 2 layers of a chain do not depend on each other.
   */
  public function arrange(array $manifests): array {
    $list = $this->moduleExtensionList->getList();
    $requires = [];

    foreach (array_keys($manifests) as $module) {
      $extension = $list[$module] ?? NULL;
      $requires[$module] = array_map(strval(...), array_keys(is_array($extension->requires ?? NULL) ? $extension->requires : []));
    }

    return $this->order($manifests, $requires);
  }

  /**
   * Reads the manifest of 1 module.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the module has no manifest or the manifests are invalid.
   */
  public function get(string $module): Manifest {
    return $this->load()[$module] ?? throw new PlanException([sprintf('Module %s has no %s. Run "drush bcg:export %s" to create one.', $module, Manifest::FILENAME, $module)]);
  }

  /**
   * Builds the plan the manifests describe together.
   *
   * @param array<string, \Drupal\bundle_class_generator\Manifest\Manifest> $manifests
   *   The manifests, upstream first.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the manifests name different schemes or a layer is invalid.
   */
  public function plan(array $manifests): Plan {
    if ($manifests === []) {
      throw new PlanException([sprintf('No module has a %s. Run "drush bcg:export MODULE" to create one.', Manifest::FILENAME)]);
    }

    $schemes = array_unique(array_map(static fn(Manifest $manifest): string => $manifest->scheme(), $manifests));

    if (count($schemes) > 1) {
      throw new PlanException([sprintf('The manifests name different schemes: %s. Use 1 scheme for every layer.', implode(', ', $schemes))]);
    }

    $layers = array_values(array_map(static fn(Manifest $manifest): array => $manifest->layer(), $manifests));

    return $this->planLoader->fromArray(['scheme' => reset($schemes), 'layers' => $layers]);
  }

  /**
   * Builds the manifest of a module from a plan and a record.
   *
   * The date changes only when the plan or the record changes, so a run that
   * changes nothing leaves the file as it is.
   *
   * @param string $module
   *   The module.
   * @param string $directory
   *   The absolute module directory.
   * @param \Drupal\bundle_class_generator\Plan\Plan $plan
   *   The plan holding the module's layer.
   * @param array<string, array{hash: string, members: array<string, string>}> $files
   *   The record of the generated files.
   * @param \Drupal\bundle_class_generator\Manifest\Manifest|null $previous
   *   The manifest on disk, if any.
   */
  public function build(string $module, string $directory, Plan $plan, array $files, ?Manifest $previous): Manifest {
    $layer = [];

    foreach ($this->planLoader->toArray($plan)['layers'] as $candidate) {
      if ($candidate['module'] === $module) {
        $layer = $candidate;
      }
    }

    unset($layer['module']);
    ksort($files);
    $manifest = new Manifest($module, $directory, ['scheme' => $plan->scheme] + $layer, $files);
    $unchanged = $previous instanceof Manifest && $previous->trusted && $previous->plan === $manifest->plan && $previous->files === $files;

    return new Manifest($module, $directory, $manifest->plan, $files, $unchanged ? $previous->generatedAt : gmdate('Y-m-d\TH:i:s\Z', $this->time->getCurrentTime()));
  }

  /**
   * Encodes a manifest as YAML.
   */
  public function encode(Manifest $manifest): string {
    return Yaml::encode([
      'format' => Manifest::FORMAT,
      'generated_at' => $manifest->generatedAt,
      'plan' => $manifest->plan,
      'files' => $manifest->files,
      'checksum' => self::checksum($manifest->files),
    ]);
  }

  /**
   * Decodes a manifest.
   *
   * @param string $module
   *   The module.
   * @param string $directory
   *   The absolute module directory.
   * @param string $yaml
   *   The manifest YAML.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the YAML is invalid or has the wrong structure.
   */
  public function decode(string $module, string $directory, string $yaml): Manifest {
    $label = $module . '/' . Manifest::FILENAME;

    try {
      $data = Yaml::decode($yaml);
    }
    catch (InvalidDataTypeException $exception) {
      throw new PlanException([sprintf('%s is not valid YAML: %s', $label, $exception->getMessage())]);
    }

    $data = is_array($data) ? $data : [];
    $errors = [];

    if (($data['format'] ?? NULL) !== Manifest::FORMAT) {
      $errors[] = sprintf('%s has format %s. This generator reads format %d.', $label, is_scalar($data['format'] ?? NULL) ? $data['format'] : 'none', Manifest::FORMAT);
    }

    if (!is_array($data['plan'] ?? NULL)) {
      $errors[] = sprintf('%s has no "plan" mapping.', $label);
    }

    $files = [];

    foreach (is_array($data['files'] ?? NULL) ? $data['files'] : [] as $path => $record) {
      if (!is_array($record) || !is_string($record['hash'] ?? NULL) || !is_array($record['members'] ?? [])) {
        $errors[] = sprintf('%s records %s without a "hash" string and a "members" mapping.', $label, $path);
        continue;
      }

      $members = array_map(strval(...), $record['members'] ?? []);
      $files[(string) $path] = ['hash' => $record['hash'], 'members' => $members];
    }

    if ($errors !== []) {
      throw new PlanException($errors);
    }

    // A new manifest written by hand has no record and no checksum yet.
    $trusted = ($data['checksum'] ?? NULL) === self::checksum($files) || ($files === [] && !isset($data['checksum']));

    return new Manifest($module, $directory, (array) $data['plan'], $files, is_string($data['generated_at'] ?? NULL) ? $data['generated_at'] : NULL, $trusted);
  }

  /**
   * Checks whether a file is recorded as generated in any manifest.
   */
  public function isRecorded(string $file): bool {
    return array_any($this->load(), static fn(Manifest $manifest): bool => str_starts_with($file, $manifest->directory . '/') && isset($manifest->files[substr($file, strlen($manifest->directory) + 1)]));
  }

  /**
   * Forgets the manifests read so far.
   */
  public function reset(): void {
    $this->manifests = NULL;
    $this->chains = [];
  }

  /**
   * Hashes the files section of a manifest.
   *
   * @param array<string, array{hash: string, members: array<string, string>}> $files
   *   The records.
   */
  public static function checksum(array $files): string {
    ksort($files);

    return substr(hash('sha256', (string) json_encode($files)), 0, 16);
  }

  /**
   * Splits manifests into chains of layers, each upstream first.
   *
   * Modules that depend on each other form 1 chain. Unrelated chains are
   * ordered by their upstream module.
   *
   * @param array<string, \Drupal\bundle_class_generator\Manifest\Manifest> $manifests
   *   The manifests, keyed by module.
   * @param array<string, list<string>> $requires
   *   Every module each module depends on, directly or not.
   *
   * @return list<array<string, \Drupal\bundle_class_generator\Manifest\Manifest>>
   *   The chains.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When 2 layers of a chain do not depend on each other.
   */
  protected function order(array $manifests, array $requires): array {
    $modules = array_map(strval(...), array_keys($manifests));
    $groups = [];

    foreach ($modules as $module) {
      $related = array_values(array_filter($modules, static fn(string $other): bool => in_array($other, $requires[$module], TRUE) || in_array($module, $requires[$other], TRUE)));
      $merged = [$module => TRUE];

      foreach ($groups as $index => $group) {
        if (array_intersect_key($group, array_flip($related)) !== []) {
          $merged += $group;
          unset($groups[$index]);
        }
      }

      $groups[] = $merged;
    }

    $chains = [];
    $errors = [];

    foreach ($groups as $group) {
      $depth = [];

      foreach (array_keys($group) as $module) {
        $depth[$module] = count(array_intersect($requires[$module], array_keys($group)));
      }

      uksort($depth, static fn(string $a, string $b): int => $depth[$a] <=> $depth[$b] ?: strcmp($a, $b));
      $ordered = array_map(strval(...), array_keys($depth));

      foreach ($ordered as $index => $module) {
        if ($index > 0 && !in_array($ordered[$index - 1], $requires[$module], TRUE)) {
          $errors[] = sprintf('Modules %s and %s both have a manifest and share a layer, but neither depends on the other. Add a dependency so the layers have 1 order.', $ordered[$index - 1], $module);
        }
      }

      $chain = [];

      foreach ($ordered as $module) {
        $chain[$module] = $manifests[$module];
      }

      $chains[$ordered[0]] = $chain;
    }

    if ($errors !== []) {
      throw new PlanException($errors);
    }

    ksort($chains);

    return array_values($chains);
  }

}
