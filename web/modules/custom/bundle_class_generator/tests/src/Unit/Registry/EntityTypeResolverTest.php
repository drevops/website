<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Registry;

use Drupal\bundle_class_generator\Registry\EntityTypeInfo;
use Drupal\bundle_class_generator\Registry\EntityTypeResolver;
use Drupal\Core\Config\Entity\ConfigEntityTypeInterface;
use Drupal\Core\Entity\EntityBase;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the entity type resolver.
 */
#[CoversClass(EntityTypeResolver::class)]
#[CoversClass(EntityTypeInfo::class)]
#[Group('bundle_class_generator')]
class EntityTypeResolverTest extends UnitTestCase {

  /**
   * Tests an entity type is described from its definitions.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param class-string $class
   *   The original entity class.
   * @param string|null $bundle_type_id
   *   The bundle entity type ID, or NULL.
   * @param array{string, string, string}|null $bundle_type
   *   The kind ('config' or 'content'), label and config prefix of the bundle
   *   entity type definition, or NULL when it does not exist.
   * @param \Drupal\bundle_class_generator\Registry\EntityTypeInfo $expected
   *   The expected description.
   */
  #[DataProvider('dataProviderEntityType')]
  public function testEntityType(string $entity_type_id, string $class, ?string $bundle_type_id, ?array $bundle_type, EntityTypeInfo $expected): void {
    // Prepare.
    $definition = $this->definition(EntityTypeInterface::class, $class, '[TEST] Content Item');
    $definition->method('getBundleEntityType')->willReturn($bundle_type_id);
    $definitions = [$entity_type_id => $definition];

    if ($bundle_type_id !== NULL && $bundle_type !== NULL) {
      [$kind, $label, $prefix] = $bundle_type;
      $bundle_definition = $this->createMock($kind === 'config' ? ConfigEntityTypeInterface::class : EntityTypeInterface::class);
      $bundle_definition->method('getLabel')->willReturn($label);

      if ($bundle_definition instanceof ConfigEntityTypeInterface) {
        $bundle_definition->method('getConfigPrefix')->willReturn($prefix);
      }

      $definitions[$bundle_type_id] = $bundle_definition;
    }

    $resolver = new EntityTypeResolver($this->entityTypeManager($definitions));

    // Act.
    $info = $resolver->entityType($entity_type_id);

    // Assert.
    $this->assertEquals($expected, $info);
  }

  /**
   * Data provider for testEntityType.
   */
  public static function dataProviderEntityType(): \Iterator {
    yield 'config bundle entity type' => [
      'node',
      Node::class,
      'node_type',
      ['config', '[TEST] Content Type', 'node.type'],
      new EntityTypeInfo('node', 'Node', Node::class, '[test] content item', '[test] content type', 'node.type', NodeInterface::class),
    ];

    yield 'multi-word entity type ID' => [
      'taxonomy_term',
      Term::class,
      'taxonomy_vocabulary',
      ['config', '[TEST] Vocabulary', 'taxonomy.vocabulary'],
      new EntityTypeInfo('taxonomy_term', 'TaxonomyTerm', Term::class, '[test] content item', '[test] vocabulary', 'taxonomy.vocabulary', TermInterface::class),
    ];

    yield 'bundle entity type without config' => [
      'node',
      Node::class,
      'node_type',
      ['content', '[TEST] Bundle Holder', ''],
      new EntityTypeInfo('node', 'Node', Node::class, '[test] content item', '[test] bundle holder', '', NodeInterface::class),
    ];

    yield 'bundle entity type not defined' => [
      'node',
      Node::class,
      'node_type',
      NULL,
      new EntityTypeInfo('node', 'Node', Node::class, '[test] content item', 'bundle', '', NodeInterface::class),
    ];

    yield 'no bundle entity type' => [
      'user',
      User::class,
      NULL,
      NULL,
      new EntityTypeInfo('user', 'User', User::class, '[test] content item', 'bundle', '', UserInterface::class),
    ];

    yield 'class without a matching interface' => [
      'thing',
      EntityBase::class,
      NULL,
      NULL,
      new EntityTypeInfo('thing', 'Thing', EntityBase::class, '[test] content item', 'bundle', '', EntityInterface::class),
    ];
  }

  /**
   * Tests a missing entity type cannot be described.
   */
  public function testEntityTypeMissing(): void {
    // Prepare.
    $resolver = new EntityTypeResolver($this->entityTypeManager([]));

    // Assert.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Entity type missing does not exist.');

    // Act.
    $resolver->entityType('missing');
  }

  /**
   * Tests the interface of a reference target.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param class-string|null $class
   *   The original entity class, or NULL when the entity type does not exist.
   * @param class-string|null $expected
   *   The expected interface.
   */
  #[DataProvider('dataProviderTargetInterface')]
  public function testTargetInterface(string $entity_type_id, ?string $class, ?string $expected): void {
    // Prepare.
    $definitions = $class === NULL ? [] : [$entity_type_id => $this->definition(EntityTypeInterface::class, $class, '[TEST] Item')];
    $resolver = new EntityTypeResolver($this->entityTypeManager($definitions));

    // Act.
    $interface = $resolver->targetInterface($entity_type_id);

    // Assert.
    $this->assertSame($expected, $interface);
  }

  /**
   * Data provider for testTargetInterface.
   */
  public static function dataProviderTargetInterface(): \Iterator {
    yield 'node' => ['node', Node::class, NodeInterface::class];
    yield 'taxonomy term' => ['taxonomy_term', Term::class, TermInterface::class];
    yield 'class without a matching interface' => ['thing', EntityBase::class, EntityInterface::class];
    yield 'missing entity type' => ['missing', NULL, NULL];
  }

  /**
   * Creates an entity type definition.
   *
   * @param class-string<\Drupal\Core\Entity\EntityTypeInterface> $interface
   *   The definition interface to mock.
   * @param class-string $class
   *   The original entity class.
   * @param string $label
   *   The singular label.
   *
   * @return \Drupal\Core\Entity\EntityTypeInterface&\PHPUnit\Framework\MockObject\MockObject
   *   The definition mock.
   */
  protected function definition(string $interface, string $class, string $label): EntityTypeInterface&MockObject {
    $definition = $this->createMock($interface);
    $definition->method('getDecoratedClasses')->willReturn([$class]);
    $definition->method('getSingularLabel')->willReturn($label);

    return $definition;
  }

  /**
   * Creates an entity type manager returning some definitions.
   *
   * @param array<string, \Drupal\Core\Entity\EntityTypeInterface> $definitions
   *   The definitions, keyed by entity type ID.
   */
  protected function entityTypeManager(array $definitions): EntityTypeManagerInterface {
    $manager = $this->createMock(EntityTypeManagerInterface::class);
    $manager->method('getDefinition')->willReturnCallback(static fn(string $entity_type_id): ?EntityTypeInterface => $definitions[$entity_type_id] ?? NULL);

    return $manager;
  }

}
