<?php

declare(strict_types=1);

namespace Drupal\Tests\do_entity\Kernel;

use Drupal\block_content\Entity\BlockContentType;
use Drupal\ct_entity\Entity\Node\Page;
use Drupal\ct_entity\Entity\Paragraph\AutomatedList as CivicthemeAutomatedList;
use Drupal\do_entity\Entity\Node\Blog;
use Drupal\do_entity\Entity\Paragraph\AutomatedList;
use Drupal\do_entity\Entity\Paragraph\StepsItem;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\Tests\do_entity\Traits\BundleClassMapTrait;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that storage hands out CivicTheme defaults, overrides and site classes.
 */
#[CoversNothing]
#[Group('do_entity')]
#[RunTestsInSeparateProcesses]
class BundleClassTest extends KernelTestBase {

  use BundleClassMapTrait;
  use MediaTypeCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'image',
    'link',
    'media',
    'node',
    'taxonomy',
    'text',
    'block_content',
    'entity_reference_revisions',
    'paragraphs',
    'ct_entity',
    'do_entity',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installEntitySchema('node');
    $this->installEntitySchema('block_content');
    $this->installEntitySchema('paragraph');
    $this->installConfig(['field', 'system', 'image', 'media', 'node']);

    foreach (static::bundleClassMap() as $entity_type_id => $classes) {
      foreach (array_keys($classes) as $bundle) {
        match ($entity_type_id) {
          'node' => NodeType::create(['type' => $bundle, 'name' => $bundle])->save(),
          'media' => $this->createMediaType('file', ['id' => $bundle, 'label' => $bundle]),
          'paragraph' => ParagraphsType::create(['id' => $bundle, 'label' => $bundle])->save(),
          'block_content' => BlockContentType::create(['id' => $bundle, 'label' => $bundle])->save(),
          default => $this->fail(sprintf('The test cannot create %s bundles.', $entity_type_id)),
        };
      }
    }
  }

  /**
   * Tests that every bundle is created as its effective class.
   */
  public function testStorageUsesEffectiveClasses(): void {
    $bundle_keys = ['block_content' => 'type', 'media' => 'bundle', 'node' => 'type', 'paragraph' => 'type'];
    $map = static::bundleClassMap();
    $this->assertNotEmpty($map);

    foreach ($map as $entity_type_id => $classes) {
      $storage = $this->container->get('entity_type.manager')->getStorage($entity_type_id);

      foreach ($classes as $bundle => $class) {
        $this->assertSame($class, $storage->create([$bundle_keys[$entity_type_id] => $bundle])::class, sprintf('%s.%s is created as %s.', $entity_type_id, $bundle, $class));
      }
    }
  }

  /**
   * Tests how the 3 kinds of bundle resolve.
   */
  public function testResolutionByLayer(): void {
    $storage = $this->container->get('entity_type.manager')->getStorage('paragraph');
    $list = $storage->create(['type' => AutomatedList::BUNDLE]);

    $this->assertInstanceOf(Page::class, $this->container->get('entity_type.manager')->getStorage('node')->create(['type' => Page::BUNDLE]), 'A CivicTheme bundle without an override gets the ct_entity class.');
    $this->assertInstanceOf(AutomatedList::class, $list, 'An overridden CivicTheme bundle gets the do_entity class.');
    $this->assertInstanceOf(CivicthemeAutomatedList::class, $list, 'The override keeps the CivicTheme class as its parent.');
    $this->assertInstanceOf(Blog::class, $this->container->get('entity_type.manager')->getStorage('node')->create(['type' => Blog::BUNDLE]), 'A site bundle gets the do_entity class.');
  }

  /**
   * Tests that a saved entity loads as its bundle class with typed values.
   */
  public function testLoadedEntityReadsTypedValues(): void {
    $this->createField('node', Blog::BUNDLE, 'field_c_n_show_toc', 'boolean');
    $this->createField('paragraph', StepsItem::BUNDLE, 'field_c_p_title', 'string');
    $this->createField('paragraph', StepsItem::BUNDLE, 'field_p_receive', 'string_long');

    $node = Blog::create(['type' => Blog::BUNDLE, 'title' => '[TEST] Blog post'])->setShowToc(TRUE);
    $node->save();
    $paragraph = StepsItem::create(['type' => StepsItem::BUNDLE])->setTitle('[TEST] Step')->setReceive(NULL);
    $paragraph->save();

    $loaded_node = $this->reload('node', $node->id());
    $loaded_paragraph = $this->reload('paragraph', $paragraph->id());

    $this->assertInstanceOf(Blog::class, $loaded_node);
    $this->assertTrue($loaded_node->getShowToc());
    $this->assertInstanceOf(StepsItem::class, $loaded_paragraph);
    $this->assertSame('[TEST] Step', $loaded_paragraph->getTitle());
    $this->assertNull($loaded_paragraph->getReceive());
  }

  /**
   * Creates a field on a bundle.
   */
  protected function createField(string $entity_type_id, string $bundle, string $field_name, string $type): void {
    FieldStorageConfig::create(['field_name' => $field_name, 'entity_type' => $entity_type_id, 'type' => $type])->save();
    FieldConfig::create(['field_name' => $field_name, 'entity_type' => $entity_type_id, 'bundle' => $bundle, 'label' => $field_name])->save();
  }

  /**
   * Loads an entity without the static cache.
   */
  protected function reload(string $entity_type_id, int|string|null $id): mixed {
    $storage = $this->container->get('entity_type.manager')->getStorage($entity_type_id);
    $storage->resetCache();

    return $storage->load($id);
  }

}
