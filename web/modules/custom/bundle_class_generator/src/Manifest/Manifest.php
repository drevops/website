<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Manifest;

/**
 * The plan of 1 module's layer and the record of the code generated from it.
 */
final readonly class Manifest {

  /**
   * The file name of a manifest in a module's root directory.
   */
  public const string FILENAME = 'bundle_class_generator.manifest.yml';

  /**
   * The version of the manifest format.
   */
  public const int FORMAT = 1;

  /**
   * Constructs the manifest.
   *
   * @param string $module
   *   The module that owns the generated code.
   * @param string $directory
   *   The absolute module directory.
   * @param array<string, mixed> $plan
   *   The layer in its plan array form without the 'module' key, plus the
   *   'scheme' key.
   * @param array<string, array{hash: string, members: array<string, string>}> $files
   *   The hashes of every generated file and its members, keyed by path
   *   relative to the module directory.
   * @param string|null $generatedAt
   *   When the record last changed, as an ISO 8601 date, or NULL before the
   *   first generation.
   * @param bool $trusted
   *   Whether the files section matches its checksum.
   */
  public function __construct(
    public string $module,
    public string $directory,
    public array $plan,
    public array $files = [],
    public ?string $generatedAt = NULL,
    public bool $trusted = TRUE,
  ) {}

  /**
   * Gets the path of the manifest file.
   */
  public function path(): string {
    return $this->directory . '/' . self::FILENAME;
  }

  /**
   * Gets the scheme the plan names.
   */
  public function scheme(): string {
    return is_string($this->plan['scheme'] ?? NULL) ? $this->plan['scheme'] : 'concept_trait';
  }

  /**
   * Gets the layer in its plan array form.
   *
   * @return array<string, mixed>
   *   The layer, with the 'module' key.
   */
  public function layer(): array {
    $layer = $this->plan;
    unset($layer['scheme']);

    return ['module' => $this->module] + $layer;
  }

  /**
   * Gets the records of the generated files when they can be trusted.
   *
   * @return array<string, array{hash: string, members: array<string, string>}>
   *   The records, or an empty list when the checksum does not match.
   */
  public function records(): array {
    return $this->trusted ? $this->files : [];
  }

}
