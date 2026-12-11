<?php

declare(strict_types=1);

namespace Drupal\Tests\drevops\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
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
  }

  /**
   * Tests that no entities leave the build untouched.
   */
  public function testViewableEntitiesEmpty(): void {
    $build = ['#markup' => 'x'];

    $this->assertSame([], _drevops_viewable_entities([], $build));
    $this->assertSame(['#markup' => 'x'], $build);
  }

  /**
   * Tests the single-entity form of the access filter.
   */
  #[DataProvider('dataProviderViewableEntity')]
  public function testViewableEntity(?bool $published, bool $expected): void {
    $node = $published === NULL ? NULL : $this->createNode('[TEST] Node', $published);
    $build = [];

    $this->assertSame($expected ? $node : NULL, _drevops_viewable_entity($node, $build));
  }

  /**
   * Data provider for testViewableEntity.
   */
  public static function dataProviderViewableEntity(): \Iterator {
    yield 'viewable' => [TRUE, TRUE];
    yield 'not viewable' => [FALSE, FALSE];
    yield 'no entity' => [NULL, FALSE];
  }

  /**
   * Tests stripping markup from plain text values.
   */
  #[DataProvider('dataProviderPlainText')]
  public function testPlainText(?string $value, ?string $expected): void {
    $this->assertSame($expected, _drevops_plain_text($value));
  }

  /**
   * Data provider for testPlainText.
   */
  public static function dataProviderPlainText(): \Iterator {
    yield 'no value' => [NULL, NULL];
    yield 'plain' => ['Step one', 'Step one'];
    yield 'markup' => ['<strong>Step</strong> one', 'Step one'];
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
