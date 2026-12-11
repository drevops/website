<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Registry;

use Drupal\bundle_class_generator\Registry\Bundle;
use Drupal\bundle_class_generator\Registry\ConfigDirectoryFieldSource;
use Drupal\bundle_class_generator\Registry\EntityTypeInfo;
use Drupal\bundle_class_generator\Registry\EntityTypeResolverInterface;
use Drupal\bundle_class_generator\Registry\Field;
use Drupal\Component\Serialization\Yaml;
use Drupal\file\FileInterface;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests reading bundles and fields from a config directory.
 */
#[CoversClass(ConfigDirectoryFieldSource::class)]
#[Group('bundle_class_generator')]
class ConfigDirectoryFieldSourceTest extends UnitTestCase {

  /**
   * Tests the bundles and fields read from configuration files.
   */
  public function testRead(): void {
    // Prepare.
    $directory = $this->fixture([
      'node.type.page.yml' => ['name' => '[TEST] Page', 'type' => 'page'],
      'node.type.article.yml' => ['label' => '[TEST] Article'],
      'node.type.landing.yml' => 'landing',
      'field.storage.node.field_title.yml' => ['type' => 'string'],
      'field.storage.node.field_image.yml' => ['type' => 'image', 'cardinality' => 1, 'settings' => ['target_type' => 'file']],
      'field.storage.node.field_tags.yml' => ['type' => 'entity_reference', 'cardinality' => -1, 'settings' => ['target_type' => 'missing']],
      'field.storage.node.field_unused.yml' => ['type' => 'string', 'cardinality' => 1],
      'field.storage.node.field_untyped.yml' => [],
      'field.field.node.page.field_title.yml' => ['label' => '[TEST] Page title'],
      'field.field.node.article.field_title.yml' => ['label' => '[TEST] Article title'],
      'field.field.node.article.field_image.yml' => ['label' => '[TEST] Image'],
      'field.field.node.page.field_tags.yml' => [],
      'field.field.node.page.field_orphan.yml' => ['label' => '[TEST] Orphan'],
      'field.field.node.landing.field_untyped.yml' => 'scalar',
      'field.storage.user.field_name.yml' => ['type' => 'string', 'cardinality' => 1],
      'field.field.user.user.field_name.yml' => ['label' => '[TEST] Name'],
      'field.storage.paragraph.field_body.yml' => ['type' => 'text_long'],
      'field.field.paragraph.banner.field_body.yml' => ['label' => '[TEST] Body'],
      'paragraphs.paragraphs_type.banner.yml' => ['label' => '[TEST] Banner'],
      'README.txt' => 'ignored',
    ]);
    $source = new ConfigDirectoryFieldSource($directory, $this->resolver());

    // Act.
    $registry = $source->read(['node', 'user']);

    // Assert.
    $this->assertSame(['node', 'user'], array_keys($registry->entityTypes()));
    $this->assertEquals([
      new Bundle('node', 'article', '[TEST] Article', ['field_image', 'field_title']),
      new Bundle('node', 'landing', 'landing', ['field_untyped']),
      new Bundle('node', 'page', '[TEST] Page', ['field_tags', 'field_title']),
      new Bundle('user', 'user', '[TEST] user', ['field_name']),
    ], $registry->bundles(), 'An entity type without bundle config has 1 bundle named after it.');
    $this->assertEquals([
      new Field('node', 'field_image', '[TEST] Image', 'image', 1, 'file', FileInterface::class, ['article']),
      new Field('node', 'field_tags', 'field_tags', 'entity_reference', -1, 'missing', NULL, ['page']),
      new Field('node', 'field_title', '[TEST] Article title', 'string', 1, NULL, NULL, ['article', 'page']),
      new Field('node', 'field_untyped', 'field_untyped', '', 1, NULL, NULL, ['landing']),
      new Field('user', 'field_name', '[TEST] Name', 'string', 1, NULL, NULL, ['user']),
    ], $registry->fields());
  }

  /**
   * Tests a directory that cannot be read.
   */
  #[DataProvider('dataProviderReadMissingDirectory')]
  public function testReadMissingDirectory(string $path): void {
    // Prepare.
    $directory = $this->fixture(['file.yml' => []]) . $path;
    $source = new ConfigDirectoryFieldSource($directory, $this->resolver());

    // Assert.
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('Cannot read the config directory %s.', $directory));

    // Act.
    $source->read(['node']);
  }

  /**
   * Data provider for testReadMissingDirectory.
   */
  public static function dataProviderReadMissingDirectory(): \Iterator {
    yield 'missing directory' => ['/missing'];
    yield 'file instead of a directory' => ['/file.yml'];
  }

  /**
   * Tests an empty directory yields entity types without bundles or fields.
   */
  public function testReadEmptyDirectory(): void {
    // Prepare.
    $source = new ConfigDirectoryFieldSource($this->fixture([]), $this->resolver());

    // Act.
    $registry = $source->read(['node']);

    // Assert.
    $this->assertSame(['node'], array_keys($registry->entityTypes()));
    $this->assertSame([], $registry->bundles());
    $this->assertSame([], $registry->fields());
  }

  /**
   * Creates a virtual config directory.
   *
   * @param array<string, mixed> $files
   *   Decoded file contents, keyed by file name.
   *
   * @return string
   *   The URL of the directory.
   */
  protected function fixture(array $files): string {
    $root = vfsStream::setup('root', NULL, ['source' => array_map(Yaml::encode(...), $files)]);

    return $root->url() . '/source';
  }

  /**
   * Creates a resolver describing node, user and file.
   */
  protected function resolver(): EntityTypeResolverInterface {
    $resolver = $this->createMock(EntityTypeResolverInterface::class);
    $resolver->method('entityType')->willReturnMap([
      ['node', new EntityTypeInfo('node', 'Node', Node::class, '[TEST] content item', '[TEST] content type', 'node.type', NodeInterface::class)],
      ['user', new EntityTypeInfo('user', 'User', User::class, '[TEST] user', 'bundle', '', UserInterface::class)],
    ]);
    $resolver->method('targetInterface')->willReturnCallback(static fn(string $entity_type_id): ?string => $entity_type_id === 'file' ? FileInterface::class : NULL);

    return $resolver;
  }

}
