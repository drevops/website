<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Kernel;

use Drupal\block_content\Entity\BlockContentType;
use Drupal\do_base\Entity\Node\Blog;
use Drupal\do_base\Entity\Paragraph\StepsItem;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\Tests\do_base\Traits\BundleClassDiscoveryTrait;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that core discovers the bundle classes from their #[Bundle] attribute.
 */
#[CoversNothing]
#[Group('do_base')]
#[RunTestsInSeparateProcesses]
class BundleClassTest extends KernelTestBase {

  use BundleClassDiscoveryTrait;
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
    'media',
    'node',
    'text',
    'block_content',
    'entity_reference_revisions',
    'paragraphs',
    'do_base',
    'do_package',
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

    foreach (static::discoverBundleClasses() as ['entity_type' => $entity_type_id, 'bundle' => $bundle]) {
      match ($entity_type_id) {
        'node' => NodeType::create(['type' => $bundle, 'name' => $bundle])->save(),
        'media' => $this->createMediaType('file', ['id' => $bundle, 'label' => $bundle]),
        'paragraph' => ParagraphsType::create(['id' => $bundle, 'label' => $bundle])->save(),
        'block_content' => BlockContentType::create(['id' => $bundle, 'label' => $bundle])->save(),
        default => $this->fail(sprintf('The test cannot create %s bundles.', $entity_type_id)),
      };
    }
  }

  /**
   * Tests that every bundle is created and loaded as its bundle class.
   */
  public function testStorageUsesBundleClasses(): void {
    $bundle_keys = ['block_content' => 'type', 'media' => 'bundle', 'node' => 'type', 'paragraph' => 'type'];

    $classes = static::discoverBundleClasses();
    $this->assertNotEmpty($classes);

    foreach ($classes as $class => ['entity_type' => $entity_type_id, 'bundle' => $bundle]) {
      $storage = $this->container->get('entity_type.manager')->getStorage($entity_type_id);
      $this->assertInstanceOf($class, $storage->create([$bundle_keys[$entity_type_id] => $bundle]), sprintf('%s.%s is created as %s.', $entity_type_id, $bundle, $class));
    }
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
