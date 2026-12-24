<?php

declare(strict_types=1);

namespace Drupal\Tests\do_feed\Kernel\Hook;

use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\do_feed\Hook\EntityDeleteHook;
use Drupal\do_feed\Hook\EntityPresaveHook;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\path_alias\PathAliasInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the feed alias kept for each automated list with a feed slug.
 */
#[CoversClass(EntityPresaveHook::class)]
#[CoversClass(EntityDeleteHook::class)]
#[Group('do_feed')]
#[RunTestsInSeparateProcesses]
class FeedAliasTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'file',
    'path',
    'path_alias',
    'paragraphs',
    'entity_reference_revisions',
    'text',
    'taxonomy',
    'views',
    'do_base',
    'ct_entity',
    'do_entity',
    'do_feed',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('paragraph');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['do_feed']);

    ParagraphsType::create(['id' => 'civictheme_automated_list', 'label' => 'Automated List'])->save();

    $this->createListField('field_c_p_list_feed_slug', 'string');
    $this->createListField('field_c_p_list_feed_title', 'string');
    $this->createListField('field_c_p_list_feed_description', 'string_long');
    $this->createListField('field_c_p_list_content_type', 'string');
    $this->createListField('field_c_p_list_topics', 'entity_reference', ['settings' => ['target_type' => 'taxonomy_term'], 'cardinality' => -1]);
    $this->createListField('field_c_p_list_site_sections', 'entity_reference', ['settings' => ['target_type' => 'taxonomy_term'], 'cardinality' => -1]);
  }

  /**
   * Tests the alias kept while a list is saved again.
   */
  public function testAliasOnSave(): void {
    // Saving a list with a slug creates the alias.
    $id = $this->createList()->id();
    $this->assertSame(['/feed/civictheme_page/all/all'], $this->aliasPaths('/feed/blog'));

    // Saving the list again keeps 1 alias.
    $this->updateList($id, 'field_c_p_list_feed_slug', 'blog');
    $this->assertSame(['/feed/civictheme_page/all/all'], $this->aliasPaths('/feed/blog'));

    // Another content type changes the path behind the alias.
    $this->updateList($id, 'field_c_p_list_content_type', 'civictheme_event');
    $this->assertSame(['/feed/civictheme_event/all/all'], $this->aliasPaths('/feed/blog'));

    // An alias deleted outside the list is created again.
    foreach ($this->aliasStorage()->loadByProperties(['alias' => '/feed/blog']) as $alias) {
      $alias->delete();
    }

    $this->assertCount(0, $this->aliasPaths('/feed/blog'));
    $this->updateList($id, 'field_c_p_list_feed_slug', 'blog');
    $this->assertSame(['/feed/civictheme_event/all/all'], $this->aliasPaths('/feed/blog'));

    // Another slug replaces the alias.
    $this->updateList($id, 'field_c_p_list_feed_slug', 'articles');
    $this->assertCount(0, $this->aliasPaths('/feed/blog'));
    $this->assertSame(['/feed/civictheme_event/all/all'], $this->aliasPaths('/feed/articles'));

    // An empty slug deletes the alias.
    $this->updateList($id, 'field_c_p_list_feed_slug', NULL);
    $this->assertCount(0, $this->aliasPaths('/feed/articles'));
  }

  /**
   * Tests that deleting a list deletes its alias.
   */
  public function testAliasOnDelete(): void {
    // A list without a slug has no alias to delete.
    $list = Paragraph::create(['type' => 'civictheme_automated_list']);
    $list->save();
    $this->assertEmpty($this->aliasStorage()->loadMultiple());
    $list->delete();
    $this->assertEmpty($this->aliasStorage()->loadMultiple());

    $list = $this->createList();
    $this->assertCount(1, $this->aliasPaths('/feed/blog'));
    $list->delete();
    $this->assertCount(0, $this->aliasPaths('/feed/blog'));
  }

  /**
   * Tests the paragraphs that get no alias.
   */
  public function testNoAlias(): void {
    // A paragraph type without the slug field gets no alias.
    ParagraphsType::create(['id' => 'civictheme_content', 'label' => 'Content'])->save();
    Paragraph::create(['type' => 'civictheme_content'])->save();
    $this->assertEmpty($this->aliasStorage()->loadMultiple());

    // A slug another list uses results in a warning.
    $this->createList();
    $this->assertEmpty($this->container->get('messenger')->messagesByType('warning'));
    $this->createList();
    $this->assertNotEmpty($this->container->get('messenger')->messagesByType('warning'));
    $this->assertCount(1, $this->aliasPaths('/feed/blog'));
  }

  /**
   * Creates a field on the automated list paragraph type.
   */
  protected function createListField(string $field_name, string $type, array $storage_values = []): void {
    FieldStorageConfig::create(['field_name' => $field_name, 'entity_type' => 'paragraph', 'type' => $type] + $storage_values)->save();
    FieldConfig::create(['field_name' => $field_name, 'entity_type' => 'paragraph', 'bundle' => 'civictheme_automated_list', 'label' => $field_name])->save();
  }

  /**
   * Creates an automated list of pages with the 'blog' feed slug.
   */
  protected function createList(): ParagraphInterface {
    $list = Paragraph::create([
      'type' => 'civictheme_automated_list',
      'field_c_p_list_feed_slug' => 'blog',
      'field_c_p_list_content_type' => 'civictheme_page',
    ]);
    $list->save();

    return $list;
  }

  /**
   * Loads a list, sets 1 field and saves it.
   */
  protected function updateList(int|string|null $id, string $field_name, ?string $value): void {
    $list = Paragraph::load($id);
    $this->assertInstanceOf(ParagraphInterface::class, $list);
    $list->set($field_name, $value);
    $list->save();
  }

  /**
   * Returns the internal paths stored for an alias.
   *
   * @return string[]
   *   The internal paths.
   */
  protected function aliasPaths(string $alias): array {
    $storage = $this->aliasStorage();
    $storage->resetCache();

    $paths = [];

    foreach ($storage->loadByProperties(['alias' => $alias]) as $entity) {
      $this->assertInstanceOf(PathAliasInterface::class, $entity);
      $paths[] = $entity->getPath();
    }

    return $paths;
  }

  /**
   * Returns the path alias storage.
   */
  protected function aliasStorage(): EntityStorageInterface {
    return $this->container->get('entity_type.manager')->getStorage('path_alias');
  }

}
