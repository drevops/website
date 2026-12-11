<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Plan;

use Drupal\Component\Serialization\Exception\InvalidDataTypeException;
use Drupal\Component\Serialization\Yaml;

/**
 * Converts plans between YAML, arrays and objects.
 */
final class PlanLoader {

  /**
   * The keys a layer accepts.
   */
  private const array LAYER_KEYS = [
    'module',
    'namespace',
    'source',
    'source_dir',
    'registration',
    'entity_types',
    'bundle_prefixes',
    'concepts',
    'manual',
    'id_getters',
    'method_names',
    'bundles',
    'exclude',
  ];

  /**
   * Reads a plan file.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the file cannot be read or describes no valid plan.
   */
  public function load(string $file): Plan {
    $yaml = is_file($file) ? file_get_contents($file) : FALSE;

    if ($yaml === FALSE) {
      throw new PlanException([sprintf('Cannot read the plan file %s.', $file)]);
    }

    return $this->fromYaml($yaml);
  }

  /**
   * Parses a plan from YAML.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the YAML is invalid or describes no valid plan.
   */
  public function fromYaml(string $yaml): Plan {
    try {
      $data = Yaml::decode($yaml);
    }
    catch (InvalidDataTypeException $exception) {
      throw new PlanException(['The plan is not valid YAML: ' . $exception->getMessage()]);
    }

    return $this->fromArray(is_array($data) ? $data : []);
  }

  /**
   * Builds a plan from its array form.
   *
   * @param array<mixed> $data
   *   The plan, as decoded from YAML.
   *
   * @throws \Drupal\bundle_class_generator\Plan\PlanException
   *   When the structure is invalid. Every problem is listed.
   */
  public function fromArray(array $data): Plan {
    $errors = [];
    $layers = [];

    if (!is_array($data['layers'] ?? NULL) || $data['layers'] === []) {
      $errors[] = 'The plan lists no layers. Add at least 1 entry under "layers".';
    }

    foreach (is_array($data['layers'] ?? NULL) ? $data['layers'] : [] as $index => $layer) {
      $layer = is_array($layer) ? $layer : [];
      $label = sprintf('Layer %s', is_string($layer['module'] ?? NULL) ? $layer['module'] : '#' . ((int) $index + 1));

      foreach (array_diff(array_keys($layer), self::LAYER_KEYS) as $key) {
        $errors[] = sprintf('%s has an unknown key "%s".', $label, $key);
      }

      if (!is_string($layer['module'] ?? NULL) || !preg_match('/^[a-z][a-z0-9_]*$/', $layer['module'])) {
        $errors[] = sprintf('%s needs a "module" machine name.', $label);
        continue;
      }

      $source = $layer['source'] ?? Layer::SOURCE_SITE;
      $registration = $layer['registration'] ?? ($source === Layer::SOURCE_DIR ? Layer::REGISTRATION_FILL_IN : Layer::REGISTRATION_ATTRIBUTE);

      if (!in_array($source, [Layer::SOURCE_DIR, Layer::SOURCE_SITE], TRUE)) {
        $errors[] = sprintf('%s has source "%s". Use "dir" or "site".', $label, $this->text($source));
      }

      if ($source === Layer::SOURCE_DIR && trim(is_string($layer['source_dir'] ?? NULL) ? $layer['source_dir'] : '') === '') {
        $errors[] = sprintf('%s reads a config directory but names none in "source_dir".', $label);
      }

      if (!in_array($registration, [Layer::REGISTRATION_FILL_IN, Layer::REGISTRATION_ATTRIBUTE], TRUE)) {
        $errors[] = sprintf('%s has registration "%s". Use "fill_in" or "attribute".', $label, $this->text($registration));
      }

      $entity_types = [];

      foreach ($this->map($layer['entity_types'] ?? NULL) as $entity_type_id => $settings) {
        if (!is_string($entity_type_id)) {
          $errors[] = sprintf('%s lists entity types as a list. Map each entity type ID to its settings, such as "node: {  }".', $label);
          continue;
        }

        $entity_types[$entity_type_id] = $this->strings(is_array($settings) ? ($settings['prefixes'] ?? []) : []);
      }

      foreach (['bundle_prefixes', 'manual', 'exclude'] as $key) {
        if (isset($layer[$key]) && (!is_array($layer[$key]) || !array_is_list($layer[$key]))) {
          $errors[] = sprintf('%s has "%s" that is not a list. Write it as a list, such as "%s: [value]".', $label, $key, $key);
        }
      }

      if ($entity_types === []) {
        $errors[] = sprintf('%s lists no entity types under "entity_types".', $label);
      }

      $concepts = [];

      foreach ($this->map($layer['concepts'] ?? NULL) as $name => $concept) {
        $name = (string) $name;
        $concept = is_array($concept) ? $concept : [];
        $methods = [];

        foreach ($this->map($concept['methods'] ?? NULL) as $method => $by_type) {
          if (!is_string($method) || !preg_match('/^[A-Z][A-Za-z0-9]*$/', $method)) {
            $errors[] = sprintf('%s: concept "%s" has the method "%s". Use a PascalCase name, such as "Title".', $label, $name, $method);
            continue;
          }

          $methods[$method] = $this->stringMap($by_type);

          if ($methods[$method] === []) {
            $errors[] = sprintf('%s: method %s of concept "%s" maps no field. Map it per entity type, such as "%s: { node: field_name }".', $label, $method, $name, $method);
          }
        }

        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $name) || $methods === []) {
          $errors[] = sprintf('%s: concept "%s" needs a PascalCase name and at least 1 method.', $label, $name);
          continue;
        }

        $concepts[$name] = new Concept($name, (string) ($concept['scope'] ?? Concept::SHARED), (string) ($concept['description'] ?? Concept::defaultDescription($name)), $methods);
      }

      $traits = [];
      $class_names = [];

      foreach ($this->map($layer['bundles'] ?? NULL) as $key => $settings) {
        $settings = is_array($settings) ? $settings : [];

        if (isset($settings['traits'])) {
          $traits[(string) $key] = $this->strings($settings['traits']);
        }

        if (isset($settings['class'])) {
          $class_names[(string) $key] = (string) $settings['class'];
        }
      }

      $layers[] = new Layer(
        $layer['module'],
        is_string($layer['namespace'] ?? NULL) ? $layer['namespace'] : 'Drupal\\' . $layer['module'] . '\\Entity',
        $this->text($source),
        is_string($layer['source_dir'] ?? NULL) ? $layer['source_dir'] : NULL,
        $this->text($registration),
        $entity_types,
        $this->strings($layer['bundle_prefixes'] ?? []),
        $concepts,
        $this->strings($layer['manual'] ?? []),
        $this->stringMap($layer['id_getters'] ?? NULL),
        $this->stringMap($layer['method_names'] ?? NULL),
        $traits,
        $class_names,
        $this->strings($layer['exclude'] ?? []),
      );
    }

    $modules = array_map(static fn(Layer $layer): string => $layer->module, $layers);

    foreach (array_unique(array_diff_assoc($modules, array_unique($modules))) as $module) {
      $errors[] = sprintf('Module %s appears in more than 1 layer.', $module);
    }

    if (isset($data['scheme']) && !is_string($data['scheme'])) {
      $errors[] = 'The plan has a "scheme" that is not a string. Name 1 scheme, such as "concept_trait".';
    }

    if ($errors !== []) {
      throw new PlanException($errors);
    }

    return new Plan(is_string($data['scheme'] ?? NULL) ? $data['scheme'] : 'concept_trait', $layers);
  }

  /**
   * Converts a plan to its array form, leaving out default values.
   *
   * @return array<string, mixed>
   *   The plan, ready to encode as YAML.
   */
  public function toArray(Plan $plan): array {
    $layers = [];

    foreach ($plan->layers as $layer) {
      $data = ['module' => $layer->module];

      if ($layer->namespace !== 'Drupal\\' . $layer->module . '\\Entity') {
        $data['namespace'] = $layer->namespace;
      }

      $data['source'] = $layer->source;

      if ($layer->sourceDir !== NULL) {
        $data['source_dir'] = $layer->sourceDir;
      }

      $data['registration'] = $layer->registration;
      $data['entity_types'] = array_map(static fn(array $prefixes): array => $prefixes === [] ? [] : ['prefixes' => $prefixes], $layer->entityTypes);
      $data['bundle_prefixes'] = $layer->bundlePrefixes;
      $data['concepts'] = [];

      foreach ($layer->concepts as $name => $concept) {
        $data['concepts'][$name] = ['scope' => $concept->scope];

        if ($concept->description !== Concept::defaultDescription($name)) {
          $data['concepts'][$name]['description'] = $concept->description;
        }

        $data['concepts'][$name]['methods'] = $concept->methods;
      }

      $data['manual'] = $layer->manual;
      $data['id_getters'] = $layer->idGetters;
      $data['method_names'] = $layer->methodNames;
      $data['bundles'] = [];

      foreach ($layer->classNames as $key => $class) {
        $data['bundles'][$key]['class'] = $class;
      }

      foreach ($layer->traits as $key => $traits) {
        $data['bundles'][$key]['traits'] = $traits;
      }

      ksort($data['bundles']);
      $data['exclude'] = $layer->exclude;
      $layers[] = array_filter($data, static fn(mixed $value): bool => $value !== []);
    }

    return ['scheme' => $plan->scheme, 'layers' => $layers];
  }

  /**
   * Converts a plan to YAML.
   */
  public function toYaml(Plan $plan): string {
    return Yaml::encode($this->toArray($plan));
  }

  /**
   * Reads a mapping, treating anything else as empty.
   *
   * @return array<int|string, mixed>
   *   The mapping.
   */
  protected function map(mixed $value): array {
    return is_array($value) ? $value : [];
  }

  /**
   * Reads a mapping of strings, dropping values that are not scalar.
   *
   * @return array<string, string>
   *   The mapping, with string keys and values.
   */
  protected function stringMap(mixed $value): array {
    $map = [];

    foreach ($this->map($value) as $key => $item) {
      if (is_scalar($item)) {
        $map[(string) $key] = (string) $item;
      }
    }

    return $map;
  }

  /**
   * Reads a list of strings, treating anything else as empty.
   *
   * @return list<string>
   *   The strings.
   */
  protected function strings(mixed $value): array {
    return is_array($value) ? array_values(array_map(strval(...), array_filter($value, is_scalar(...)))) : [];
  }

  /**
   * Renders a scalar for an error message.
   */
  protected function text(mixed $value): string {
    return is_scalar($value) ? (string) $value : get_debug_type($value);
  }

}
