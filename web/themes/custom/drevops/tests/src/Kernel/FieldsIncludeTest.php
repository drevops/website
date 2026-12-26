<?php

declare(strict_types=1);

namespace Drupal\Tests\drevops\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the helpers the theme renders bundle class values with.
 */
#[CoversNothing]
#[Group('drevops')]
#[RunTestsInSeparateProcesses]
class FieldsIncludeTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'field', 'text', 'filter', 'node'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['filter', 'node']);

    NodeType::create(['type' => 'blog', 'name' => 'Blog'])->save();

    // Reserve uid 1, which bypasses every access check.
    $this->createUser();
    $this->setCurrentUser($this->createUser(['access content']));

    require_once $this->root . '/themes/custom/drevops/includes/fields.inc';
  }

  /**
   * Tests that only viewable entities are kept and all of them are cached.
   */
  public function testViewableEntities(): void {
    $published = $this->createNode('[TEST] Published', TRUE);
    $unpublished = $this->createNode('[TEST] Unpublished', FALSE);
    $build = ['#cache' => ['tags' => ['existing']]];

    $viewable = _drevops_viewable_entities([3 => $published, 5 => $unpublished], $build);

    $this->assertSame([3 => $published], $viewable);
    $this->assertContains('existing', $build['#cache']['tags']);
    $this->assertContains('node:' . $published->id(), $build['#cache']['tags']);
    $this->assertContains('node:' . $unpublished->id(), $build['#cache']['tags']);
    $this->assertContains('user.permissions', $build['#cache']['contexts']);

    // No entities leave the build untouched.
    $build = ['#markup' => 'x'];
    $this->assertSame([], _drevops_viewable_entities([], $build));
    $this->assertSame(['#markup' => 'x'], $build);

    // The single-entity form applies the same filter.
    $build = [];
    $this->assertSame($published, _drevops_viewable_entity($published, $build), 'viewable');
    $this->assertNull(_drevops_viewable_entity($unpublished, $build), 'not viewable');
    $this->assertNull(_drevops_viewable_entity(NULL, $build), 'no entity');
  }

  /**
   * Creates a saved blog node.
   */
  protected function createNode(string $title, bool $published): NodeInterface {
    $node = Node::create(['type' => 'blog', 'title' => $title, 'status' => $published]);
    $node->save();

    return $node;
  }

}
