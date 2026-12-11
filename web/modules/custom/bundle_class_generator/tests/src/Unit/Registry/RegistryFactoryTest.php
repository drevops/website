<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Registry;

use Drupal\bundle_class_generator\Plan\Layer;
use Drupal\bundle_class_generator\Plan\Plan;
use Drupal\bundle_class_generator\Registry\ConfigDirectoryFieldSource;
use Drupal\bundle_class_generator\Registry\EntityTypeInfo;
use Drupal\bundle_class_generator\Registry\EntityTypeResolverInterface;
use Drupal\bundle_class_generator\Registry\FieldRegistry;
use Drupal\bundle_class_generator\Registry\FieldSourceInterface;
use Drupal\bundle_class_generator\Registry\RegistryFactory;
use Drupal\Component\Serialization\Yaml;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests building the registries of a plan.
 */
#[CoversClass(RegistryFactory::class)]
#[Group('bundle_class_generator')]
class RegistryFactoryTest extends UnitTestCase {

  /**
   * Tests the directory a config directory source reads.
   */
  #[DataProvider('dataProviderDirectorySource')]
  public function testDirectorySource(string $directory, string $expected): void {
    // Prepare.
    $factory = new RegistryFactory($this->resolver(), $this->createMock(FieldSourceInterface::class), '/app/web');

    // Act.
    $source = $factory->directorySource($directory);

    // Assert.
    $this->assertInstanceOf(ConfigDirectoryFieldSource::class, $source);
    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage(sprintf('Cannot read the config directory %s.', $expected));
    $source->read(['node']);
  }

  /**
   * Data provider for testDirectorySource.
   */
  public static function dataProviderDirectorySource(): \Iterator {
    yield 'relative to the Drupal root' => ['../config/missing', '/app/web/../config/missing'];
    yield 'absolute' => ['/missing/config', '/missing/config'];
    yield 'stream wrapper' => ['vfs://missing/config', 'vfs://missing/config'];
  }

  /**
   * Tests the site source is the injected one.
   */
  public function testSiteSource(): void {
    // Prepare.
    $site_source = $this->createMock(FieldSourceInterface::class);
    $factory = new RegistryFactory($this->resolver(), $site_source, '/app/web');

    // Act.
    $source = $factory->siteSource();

    // Assert.
    $this->assertSame($site_source, $source);
  }

  /**
   * Tests each layer reads its registry from its own source.
   */
  public function testForPlan(): void {
    // Prepare.
    $root = vfsStream::setup('root', NULL, ['config' => array_map(Yaml::encode(...), ['node.type.page.yml' => ['name' => '[TEST] Page']])]);
    $site_registry = new FieldRegistry([], [], []);
    $site_source = $this->createMock(FieldSourceInterface::class);
    $site_source->expects($this->once())->method('read')->with(['node', 'paragraph'])->willReturn($site_registry);
    $factory = new RegistryFactory($this->resolver(), $site_source, '/app/web');
    $plan = new Plan('concept_trait', [
      new Layer('upstream_entity', 'Drupal\\upstream_entity\\Entity', Layer::SOURCE_DIR, $root->url() . '/config', Layer::REGISTRATION_FILL_IN, ['node' => []]),
      new Layer('site_entity', 'Drupal\\site_entity\\Entity', Layer::SOURCE_SITE, NULL, Layer::REGISTRATION_ATTRIBUTE, ['node' => [], 'paragraph' => ['field_p_']]),
    ]);

    // Act.
    $registries = $factory->forPlan($plan);

    // Assert.
    $this->assertSame(['upstream_entity', 'site_entity'], array_keys($registries));
    $this->assertSame('[TEST] Page', $registries['upstream_entity']->bundle('node', 'page')?->label);
    $this->assertSame($site_registry, $registries['site_entity']);
  }

  /**
   * Creates a resolver describing node.
   */
  protected function resolver(): EntityTypeResolverInterface {
    $resolver = $this->createMock(EntityTypeResolverInterface::class);
    $resolver->method('entityType')->willReturn(new EntityTypeInfo('node', 'Node', Node::class, '[TEST] content item', '[TEST] content type', 'node.type', NodeInterface::class));

    return $resolver;
  }

}
