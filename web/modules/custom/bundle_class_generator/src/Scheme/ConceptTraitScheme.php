<?php

declare(strict_types=1);

namespace Drupal\bundle_class_generator\Scheme;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\EntityReferenceFieldItemListInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\link\LinkItemInterface;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\datetime_range\Plugin\Field\FieldType\DateRangeItem;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\bundle_class_generator\Plan\Accessor;
use Drupal\bundle_class_generator\Plan\Concept;
use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\Naming;
use Drupal\bundle_class_generator\Plan\ResolvedBundle;
use Drupal\bundle_class_generator\Plan\ResolvedConcept;
use Drupal\bundle_class_generator\Plan\ResolvedLayer;
use Drupal\bundle_class_generator\Registry\EntityTypeInfo;

/**
 * Concept interfaces with 1 trait per entity type, and an abstract base.
 *
 * Every entity type gets an abstract base class. Fields that several bundles
 * share are grouped into <Concept>FieldInterface interfaces, each implemented
 * by 1 <Concept>FieldTrait per entity type. Fields that 1 bundle carries
 * become plain methods on its class.
 */
final class ConceptTraitScheme implements HierarchySchemeInterface {

  /**
   * The ID plans use for this scheme.
   */
  public const string ID = 'concept_trait';

  /**
   * Classes the methods of each accessor kind refer to by short name.
   *
   * 'target' stands for the reference target interface of the field.
   */
  private const array KIND_IMPORTS = [
    'date' => [DrupalDateTime::class],
    'daterange' => [DateRangeItem::class],
    'entities' => ['target'],
    'entity' => ['target'],
    'image' => [ImageItem::class, FileInterface::class],
    'link' => [LinkItemInterface::class],
  ];

  /**
   * The maximum length of a class declaration kept on 1 line.
   */
  private const int LINE_LENGTH = 160;

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return self::ID;
  }

  /**
   * {@inheritdoc}
   */
  public function description(): string {
    return 'An abstract class per entity type; shared fields grouped into concept interfaces, each with 1 trait per entity type; plain methods for single-bundle fields.';
  }

  /**
   * {@inheritdoc}
   */
  public function templateDirectory(): string {
    return self::ID;
  }

  /**
   * {@inheritdoc}
   */
  public function files(array $layers): array {
    $files = [];
    $bases = [];
    $by_layer = [];

    foreach ($layers as $resolved) {
      $by_layer[$resolved->layer->module] = $resolved->layer;
    }

    foreach ($layers as $resolved) {
      $layer = $resolved->layer;
      $scaffolds = [];

      foreach (array_keys($layer->entityTypes) as $entity_type_id) {
        if (!isset($bases[$entity_type_id])) {
          $bases[$entity_type_id] = $layer;
          $scaffolds[] = $resolved->registry->entityType($entity_type_id);
        }
      }

      $reserved = $this->reservedNames($resolved, $scaffolds);
      array_push($files, ...$this->scaffoldFiles($layer, $scaffolds, $reserved));

      foreach ($resolved->concepts as $concept) {
        if (!$concept->manual) {
          array_push($files, ...$this->conceptFiles($resolved, $concept, $reserved));
        }
      }

      foreach ($resolved->bundles as $bundle) {
        $files[] = $this->bundleFile($resolved, $bundle, $bases, $by_layer, $reserved);
      }

      if ($layer->registration === Layer::REGISTRATION_FILL_IN && $resolved->bundles !== []) {
        $files[] = $this->hookFile($resolved);
      }

      $test = $this->testFile($resolved, $by_layer);

      if ($test instanceof GeneratedFile) {
        $files[] = $test;
      }
    }

    return $files;
  }

  /**
   * Gets the fully qualified name of a concept interface.
   */
  public static function interfaceName(Layer $layer, ResolvedConcept|Concept $concept): string {
    $concept = $concept instanceof ResolvedConcept ? $concept->concept : $concept;

    return $layer->namespace . ($concept->scope === Concept::SHARED ? '' : '\\' . Naming::camel($concept->scope)) . '\\' . $concept->name . 'FieldInterface';
  }

  /**
   * Converts a namespace under a module's root namespace to a path.
   *
   * @throws \InvalidArgumentException
   *   When the namespace is outside the module's PSR-4 root.
   */
  public static function path(string $module, string $namespace, string $name): string {
    $root = 'Drupal\\' . $module;

    if ($namespace !== $root && !str_starts_with($namespace, $root . '\\')) {
      throw new \InvalidArgumentException(sprintf('Namespace %s is outside the %s module.', $namespace, $module));
    }

    return 'src/' . ltrim(str_replace('\\', '/', substr($namespace, strlen($root) + 1)) . '/', '/') . $name . '.php';
  }

  /**
   * Lists the short names declared in each namespace of a layer.
   *
   * @param \Drupal\bundle_class_generator\Plan\ResolvedLayer $resolved
   *   The resolved layer.
   * @param list<\Drupal\bundle_class_generator\Registry\EntityTypeInfo> $scaffolds
   *   The entity types whose base classes the layer holds.
   *
   * @return array<string, list<string>>
   *   Short names, keyed by namespace.
   */
  protected function reservedNames(ResolvedLayer $resolved, array $scaffolds): array {
    $layer = $resolved->layer;
    $reserved = [];

    foreach ($scaffolds as $entity_type) {
      $reserved[$layer->namespace][] = 'FieldTrait';
      $reserved[$layer->namespace][] = 'BundleGuardTrait';
      $reserved[$layer->namespace . '\\' . $entity_type->namespace][] = 'Abstract' . $entity_type->namespace;
      $reserved[$layer->namespace . '\\' . $entity_type->namespace][] = $entity_type->namespace . 'Interface';
    }

    foreach ($resolved->concepts as $concept) {
      foreach (array_keys($concept->accessors) as $entity_type_id) {
        $entity_type = $resolved->registry->entityType($entity_type_id);
        $interface = self::interfaceName($layer, $concept);
        $reserved[substr($interface, 0, (int) strrpos($interface, '\\'))][] = $concept->concept->name . 'FieldInterface';
        $reserved[$layer->namespace . '\\' . $entity_type->namespace][] = $concept->concept->name . 'FieldTrait';
      }
    }

    foreach ($resolved->bundles as $bundle) {
      $namespace = $layer->namespace . '\\' . $resolved->registry->entityType($bundle->bundle->entityType)->namespace;
      $reserved[$namespace][] = $bundle->className;

      foreach ($bundle->traits as $trait) {
        $reserved[substr($trait, 0, (int) strrpos($trait, '\\'))][] = substr($trait, (int) strrpos($trait, '\\') + 1);
      }
    }

    return array_map(static fn(array $names): array => array_values(array_unique($names)), $reserved);
  }

  /**
   * Lists the base files of the entity types a layer is the lowest for.
   *
   * @param \Drupal\bundle_class_generator\Plan\Layer $layer
   *   The layer.
   * @param list<\Drupal\bundle_class_generator\Registry\EntityTypeInfo> $scaffolds
   *   The entity types.
   * @param array<string, list<string>> $reserved
   *   Short names declared in each namespace.
   *
   * @return list<\Drupal\bundle_class_generator\Scheme\GeneratedFile>
   *   The scaffold files.
   */
  protected function scaffoldFiles(Layer $layer, array $scaffolds, array $reserved): array {
    if ($scaffolds === []) {
      return [];
    }

    $root = $layer->namespace;
    $files = [
      new GeneratedFile($layer->module, self::path($layer->module, $root, 'FieldTrait'), 'scaffold/field-trait.php.twig', [
        'namespace' => $root,
        'imports' => [
          DrupalDateTime::class,
          EntityInterface::class,
          EntityReferenceFieldItemListInterface::class,
          FieldItemListInterface::class,
          DateTimeItemInterface::class,
          LinkItemInterface::class,
        ],
      ], TRUE),
      new GeneratedFile($layer->module, self::path($layer->module, $root, 'BundleGuardTrait'), 'scaffold/bundle-guard-trait.php.twig', [
        'namespace' => $root,
        'imports' => [],
      ], TRUE),
    ];

    foreach ($scaffolds as $entity_type) {
      $namespace = $root . '\\' . $entity_type->namespace;
      $interface = $entity_type->namespace . 'Interface';
      $imports = new Imports($namespace, $reserved[$namespace] ?? []);
      $core_interface = $imports->name($entity_type->coreInterface);

      $files[] = new GeneratedFile($layer->module, self::path($layer->module, $namespace, $interface), 'scaffold/entity-interface.php.twig', [
        'namespace' => $namespace,
        'imports' => $imports->lines(),
        'label' => $entity_type->label,
        'name' => $interface,
        'core_interface' => $core_interface,
      ], TRUE);

      $imports = new Imports($namespace, $reserved[$namespace] ?? []);
      $imports->name($root . '\\BundleGuardTrait');
      $imports->name($root . '\\FieldTrait');
      $core_class = $imports->name($entity_type->coreClass);

      $files[] = new GeneratedFile($layer->module, self::path($layer->module, $namespace, 'Abstract' . $entity_type->namespace), 'scaffold/abstract-base.php.twig', [
        'namespace' => $namespace,
        'imports' => $imports->lines(),
        'label' => $entity_type->label,
        'name' => 'Abstract' . $entity_type->namespace,
        'core_class' => $core_class,
        'interface' => $interface,
      ], TRUE);
    }

    return $files;
  }

  /**
   * Lists the interface and traits of a concept.
   *
   * @param \Drupal\bundle_class_generator\Plan\ResolvedLayer $resolved
   *   The resolved layer declaring the concept.
   * @param \Drupal\bundle_class_generator\Plan\ResolvedConcept $concept
   *   The concept.
   * @param array<string, list<string>> $reserved
   *   Short names declared in each namespace.
   *
   * @return list<\Drupal\bundle_class_generator\Scheme\GeneratedFile>
   *   The interface file, then 1 trait file per entity type.
   */
  protected function conceptFiles(ResolvedLayer $resolved, ResolvedConcept $concept, array $reserved): array {
    $layer = $resolved->layer;
    // Entity types follow the layer's order, so the plan's method maps can
    // list them in any order.
    $entity_type_ids = array_values(array_intersect(array_keys($layer->entityTypes), array_keys($concept->accessors)));
    $entity_types = array_map($resolved->registry->entityType(...), $entity_type_ids);
    $interface = self::interfaceName($layer, $concept);
    $namespace = substr($interface, 0, (int) strrpos($interface, '\\'));
    $imports = new Imports($namespace, $reserved[$namespace] ?? []);
    $accessors = array_map(fn(Accessor $accessor): array => $this->accessorVariables($accessor, $imports, FALSE), $concept->accessors[$entity_types[0]->id]);

    $files = [
      new GeneratedFile($layer->module, self::path($layer->module, $namespace, $concept->concept->name . 'FieldInterface'), 'concept-interface.php.twig', [
        'namespace' => $namespace,
        'imports' => $imports->lines(),
        'description' => $concept->concept->description,
        'entity_words' => array_map(static fn(EntityTypeInfo $entity_type): string => $entity_type->label . 's', $entity_types),
        'name' => $concept->concept->name,
        'accessors' => $accessors,
      ]),
    ];

    foreach ($entity_types as $entity_type) {
      $trait_namespace = $layer->namespace . '\\' . $entity_type->namespace;
      $imports = new Imports($trait_namespace, $reserved[$trait_namespace] ?? []);
      $imports->name(ReadsField::class);
      $accessors = array_map(fn(Accessor $accessor): array => $this->accessorVariables($accessor, $imports, TRUE), $concept->accessors[$entity_type->id]);

      $files[] = new GeneratedFile($layer->module, self::path($layer->module, $trait_namespace, $concept->concept->name . 'FieldTrait'), 'concept-trait.php.twig', [
        'namespace' => $trait_namespace,
        'imports' => $imports->lines(),
        'description' => $concept->concept->description,
        'entity_words' => $entity_type->label . 's',
        'interface' => $namespace === $trait_namespace ? $concept->concept->name . 'FieldInterface' : '\\' . $interface,
        'fields' => array_map(static fn(Accessor $accessor): string => "'" . $accessor->field->name . "'", $concept->accessors[$entity_type->id]),
        'name' => $concept->concept->name,
        'accessors' => $accessors,
      ]);
    }

    return $files;
  }

  /**
   * Describes the class of 1 bundle.
   *
   * @param \Drupal\bundle_class_generator\Plan\ResolvedLayer $resolved
   *   The resolved layer generating the class.
   * @param \Drupal\bundle_class_generator\Plan\ResolvedBundle $bundle
   *   The bundle.
   * @param array<string, \Drupal\bundle_class_generator\Plan\Layer> $bases
   *   The layer holding the base class of each entity type.
   * @param array<string, \Drupal\bundle_class_generator\Plan\Layer> $layers
   *   Every layer, keyed by module.
   * @param array<string, list<string>> $reserved
   *   Short names declared in each namespace.
   */
  protected function bundleFile(ResolvedLayer $resolved, ResolvedBundle $bundle, array $bases, array $layers, array $reserved): GeneratedFile {
    $layer = $resolved->layer;
    $entity_type = $resolved->registry->entityType($bundle->bundle->entityType);
    $namespace = $layer->namespace . '\\' . $entity_type->namespace;
    $imports = new Imports($namespace, $reserved[$namespace] ?? []);

    if ($layer->registration === Layer::REGISTRATION_ATTRIBUTE) {
      $imports->name(Bundle::class);
    }

    $parent = $bundle->parent instanceof ResolvedBundle
      ? $imports->name($this->bundleClassName($layers[$bundle->parent->module], $entity_type, $bundle->parent), Naming::camel($bundle->parent->module))
      : $imports->name($bases[$entity_type->id]->namespace . '\\' . $entity_type->namespace . '\\Abstract' . $entity_type->namespace);

    $interfaces = [];
    $traits = [];

    foreach ($bundle->concepts as $concept) {
      $owner = $layers[$concept->module];
      $interfaces[] = $imports->name(self::interfaceName($owner, $concept));
      $traits[] = $imports->name($owner->namespace . '\\' . $entity_type->namespace . '\\' . $concept->concept->name . 'FieldTrait');
    }

    foreach ($bundle->traits as $trait) {
      $traits[] = $imports->name($trait);
    }

    if ($bundle->plain !== []) {
      $imports->name(ReadsField::class);
    }

    $accessors = array_map(fn(Accessor $accessor): array => $this->accessorVariables($accessor, $imports, TRUE), $bundle->plain);
    sort($interfaces);
    $declaration = 'class ' . $bundle->className . ' extends ' . $parent . ' implements ' . implode(', ', $interfaces) . ' {';

    return new GeneratedFile($layer->module, self::path($layer->module, $namespace, $bundle->className), 'bundle-class.php.twig', [
      'namespace' => $namespace,
      'imports' => $imports->lines(),
      'label' => $bundle->bundle->label,
      'bundle_label' => $entity_type->bundleLabel,
      'attribute' => $layer->registration === Layer::REGISTRATION_ATTRIBUTE,
      'entity_type' => $entity_type->id,
      'class_name' => $bundle->className,
      'parent' => $parent,
      'interfaces' => $interfaces,
      'implements_inline' => strlen($declaration) <= self::LINE_LENGTH,
      'traits' => $traits,
      'bundle' => $bundle->parent instanceof ResolvedBundle ? '' : $bundle->bundle->name,
      'accessors' => $accessors,
    ]);
  }

  /**
   * Describes the fill-in hook that registers a layer's classes.
   */
  protected function hookFile(ResolvedLayer $resolved): GeneratedFile {
    $layer = $resolved->layer;
    $namespace = 'Drupal\\' . $layer->module . '\\Hook';
    $imports = new Imports($namespace, ['EntityBundleInfoAlterHook']);
    $imports->name(Hook::class);
    $class_map = [];

    foreach ($resolved->bundles as $bundle) {
      $entity_type = $resolved->registry->entityType($bundle->bundle->entityType);
      $class_map[$entity_type->id][] = $imports->name($layer->namespace . '\\' . $entity_type->namespace . '\\' . $bundle->className, $entity_type->namespace);
    }

    ksort($class_map);
    $class_map = array_map(static function (array $classes): array {
      sort($classes);

      return $classes;
    }, $class_map);

    return new GeneratedFile($layer->module, 'src/Hook/EntityBundleInfoAlterHook.php', 'bundle-info-alter-hook.php.twig', [
      'namespace' => $namespace,
      'imports' => $imports->lines(),
      'module' => $layer->module,
      'class_map' => $class_map,
    ]);
  }

  /**
   * Describes the unit test of a layer's generated accessors.
   *
   * Each concept trait is tested through the first class that uses it, and
   * each plain method through its own class.
   *
   * @param \Drupal\bundle_class_generator\Plan\ResolvedLayer $resolved
   *   The resolved layer.
   * @param array<string, \Drupal\bundle_class_generator\Plan\Layer> $layers
   *   Every layer, keyed by module.
   */
  protected function testFile(ResolvedLayer $resolved, array $layers): ?GeneratedFile {
    $layer = $resolved->layer;
    $namespace = 'Drupal\\Tests\\' . $layer->module . '\\Unit';
    $class_name = Naming::camel($layer->module) . 'FieldAccessorTest';
    $imports = new Imports($namespace, [$class_name]);
    $rows = [];
    $covers = [];
    $tested = [];

    foreach ($resolved->bundles as $bundle) {
      $entity_type = $resolved->registry->entityType($bundle->bundle->entityType);
      $accessors = $bundle->plain;

      foreach ($bundle->concepts as $concept) {
        $key = $concept->concept->name . '.' . $entity_type->id;

        if ($concept->module === $layer->module && !$concept->manual && !isset($tested[$key])) {
          $tested[$key] = TRUE;
          array_push($accessors, ...$concept->accessors[$entity_type->id]);
        }
      }

      if ($accessors === []) {
        continue;
      }

      // Bundle classes of different entity types can share a short name.
      $alias = $imports->alias($this->bundleClassName($layers[$bundle->module], $entity_type, $bundle), $entity_type->namespace . $bundle->className);
      $covers[] = $alias;

      foreach ($accessors as $accessor) {
        $rows[] = [
          'alias' => $alias,
          'target' => $accessor->field->targetInterface === NULL ? '' : $imports->name($accessor->field->targetInterface),
          'a' => $this->accessorVariables($accessor, $imports, FALSE),
        ];

        if ($accessor->kind === 'image') {
          $imports->name(FileInterface::class);
        }
      }
    }

    if ($rows === []) {
      return NULL;
    }

    sort($covers);

    return new GeneratedFile($layer->module, 'tests/src/Unit/' . $class_name . '.php', 'accessor-test.php.twig', [
      'namespace' => $namespace,
      'imports' => $imports->lines(),
      'module' => $layer->module,
      'class_name' => $class_name,
      'covers' => $covers,
      'rows' => $rows,
    ]);
  }

  /**
   * Gets the fully qualified name of a bundle class.
   */
  protected function bundleClassName(Layer $layer, EntityTypeInfo $entity_type, ResolvedBundle $bundle): string {
    return $layer->namespace . '\\' . $entity_type->namespace . '\\' . $bundle->className;
  }

  /**
   * Builds the template variables of 1 accessor, importing what it refers to.
   *
   * @param \Drupal\bundle_class_generator\Plan\Accessor $accessor
   *   The accessor.
   * @param \Drupal\bundle_class_generator\Scheme\Imports $imports
   *   The imports of the file the accessor is rendered into.
   * @param bool $implemented
   *   Whether the file holds the method bodies rather than declarations.
   *
   * @return array<string, mixed>
   *   The variables.
   */
  protected function accessorVariables(Accessor $accessor, Imports $imports, bool $implemented): array {
    $target = $accessor->field->targetInterface;
    $short = '';
    $names = [];

    foreach (self::KIND_IMPORTS[$accessor->kind] ?? [] as $class) {
      // A declaration of a multi-reference getter returns a plain array, so
      // the interface names the target only in its docblock.
      if ($class === 'target' && $accessor->kind === 'entities' && !$implemented) {
        continue;
      }

      if ($class === 'target') {
        $short = $imports->name((string) $target);
        continue;
      }

      // An imported class can get an alias when a local class shares its
      // name, so the templates use the name the file imports it under.
      $names[substr($class, (int) strrpos($class, '\\') + 1)] = $imports->name($class);
    }

    return [
      'names' => $names,
      'kind' => $accessor->kind,
      'field' => $accessor->field->name,
      'label' => "'" . $accessor->field->label . "'",
      'method' => $accessor->method,
      'id_getter' => $accessor->idGetter,
      'target' => $short,
      'target_fqcn' => $target === NULL ? '' : '\\' . $target,
    ];
  }

}
