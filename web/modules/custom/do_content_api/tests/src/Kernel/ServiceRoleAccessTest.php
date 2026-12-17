<?php

declare(strict_types=1);

namespace Drupal\Tests\do_content_api\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Yaml\Yaml;

/**
 * Tests the node access the exported content API service role produces.
 */
#[CoversNothing]
#[Group('do_content_api')]
#[RunTestsInSeparateProcesses]
class ServiceRoleAccessTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * Content types the role manages.
   */
  protected const array API_BUNDLES = ['blog', 'civictheme_alert', 'civictheme_event', 'civictheme_page', 'project'];

  /**
   * A content type outside the role's reach.
   */
  protected const string OTHER_BUNDLE = 'other';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'filter'];

  /**
   * The account holding the role's node permissions.
   */
  protected UserInterface $apiUser;

  /**
   * The account that authors every node under test.
   */
  protected UserInterface $author;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['filter', 'node']);

    foreach ([...self::API_BUNDLES, self::OTHER_BUNDLE] as $bundle) {
      NodeType::create(['type' => $bundle, 'name' => $bundle, 'new_revision' => TRUE])->save();
    }

    // Reserve uid 1, which bypasses every access check.
    $this->createUser();
    $this->author = $this->createUser(['access content']);
    $this->apiUser = $this->createUser($this->nodePermissions());
  }

  /**
   * Tests the entity and revision operations on each content type.
   */
  #[DataProvider('dataProviderNodeOperation')]
  public function testNodeOperation(string $bundle, string $operation, bool $expected): void {
    // Prepare.
    $node = $this->createNodeWithPastRevision($bundle);

    // Act.
    $access = $node->access($operation, $this->apiUser);

    // Assert.
    $this->assertSame($expected, $access);
  }

  /**
   * Data provider for testNodeOperation.
   */
  public static function dataProviderNodeOperation(): \Iterator {
    foreach (self::API_BUNDLES as $bundle) {
      yield $bundle . ' update' => [$bundle, 'update', TRUE];
      yield $bundle . ' delete' => [$bundle, 'delete', TRUE];
      yield $bundle . ' view revisions' => [$bundle, 'view all revisions', TRUE];
      yield $bundle . ' revert revision' => [$bundle, 'revert revision', TRUE];
      yield $bundle . ' delete revision' => [$bundle, 'delete revision', TRUE];
    }

    yield 'other update' => [self::OTHER_BUNDLE, 'update', FALSE];
    yield 'other delete' => [self::OTHER_BUNDLE, 'delete', FALSE];
    yield 'other view revisions' => [self::OTHER_BUNDLE, 'view all revisions', FALSE];
    yield 'other revert revision' => [self::OTHER_BUNDLE, 'revert revision', FALSE];
    yield 'other delete revision' => [self::OTHER_BUNDLE, 'delete revision', FALSE];
  }

  /**
   * Tests edit access to the base fields of a managed node.
   */
  #[DataProvider('dataProviderFieldEdit')]
  public function testFieldEdit(string $field_name, bool $expected): void {
    // Prepare.
    $node = $this->createNodeWithPastRevision('civictheme_page');

    // Act.
    $access = $node->get($field_name)->access('edit', $this->apiUser);

    // Assert.
    $this->assertSame($expected, $access);
  }

  /**
   * Data provider for testFieldEdit.
   */
  public static function dataProviderFieldEdit(): \Iterator {
    yield 'title' => ['title', TRUE];
    yield 'revision log' => ['revision_log', TRUE];
    yield 'author' => ['uid', FALSE];
    yield 'authored on' => ['created', FALSE];
    yield 'promoted' => ['promote', FALSE];
    yield 'sticky' => ['sticky', FALSE];
    yield 'published status' => ['status', FALSE];
  }

  /**
   * Creates a published node by another author, loaded as a past revision.
   *
   * Revert and delete are refused on the default revision, so the revision
   * operations are checked against the one before it.
   */
  protected function createNodeWithPastRevision(string $bundle): NodeInterface {
    $node = Node::create(['type' => $bundle, 'title' => 'First', 'uid' => $this->author->id(), 'status' => NodeInterface::PUBLISHED]);
    $node->save();
    $past_revision_id = $node->getRevisionId();

    $node->setNewRevision();
    $node->setTitle('Second');
    $node->save();

    $past = $this->container->get('entity_type.manager')->getStorage('node')->loadRevision($past_revision_id);

    if (!$past instanceof NodeInterface) {
      throw new \RuntimeException('The past revision did not load.');
    }

    return $past;
  }

  /**
   * Returns the role's exported permissions that this test installs.
   *
   * Permissions of modules outside $modules are dropped, because creating a
   * role with an undefined permission fails.
   *
   * @return string[]
   *   The permissions.
   */
  protected function nodePermissions(): array {
    $path = dirname($this->root) . '/config/default/user.role.do_content_api.yml';
    $exported = Yaml::parseFile($path)['permissions'];
    $defined = array_keys($this->container->get('user.permissions')->getPermissions());

    return array_values(array_intersect($exported, $defined));
  }

}
