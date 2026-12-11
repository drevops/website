<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\civictheme\CivicthemeColorManager;
use Drupal\civictheme\CivicthemeStylesheetGenerator;
use Drupal\Core\Asset\AssetQueryStringInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\Config;
use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\ConfigEvents;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Extension\ThemeHandlerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\do_base\EventSubscriber\ThemeColorSubscriber;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that the colour stylesheet is purged when theme colours change.
 */
#[CoversClass(ThemeColorSubscriber::class)]
#[Group('do_base')]
class ThemeColorSubscriberTest extends DoBaseUnitTestBase {

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    \Drupal::unsetContainer();

    parent::tearDown();
  }

  /**
   * Tests when the colour cache is invalidated.
   *
   * @param string $config_name
   *   The name of the saved config.
   * @param bool $colors_changed
   *   Whether the 'colors' key changed.
   * @param bool $resolves_manager
   *   Whether the class resolver returns a colour manager.
   * @param bool $expect_invalidate
   *   Whether the cache is expected to be invalidated.
   */
  #[DataProvider('dataProviderOnSave')]
  public function testOnSave(string $config_name, bool $colors_changed, bool $resolves_manager, bool $expect_invalidate): void {
    // Prepare.
    $config = $this->createMock(Config::class);
    $config->method('getName')->willReturn($config_name);
    $event = $this->createMock(ConfigCrudEvent::class);
    $event->method('getConfig')->willReturn($config);
    $event->method('isChanged')->with('colors')->willReturn($colors_changed);

    $tags_invalidator = $this->createMock(CacheTagsInvalidatorInterface::class);
    $tags_invalidator->expects($expect_invalidate ? $this->once() : $this->never())->method('invalidateTags')->with(['library_info']);
    $query_string = $this->createMock(AssetQueryStringInterface::class);
    $query_string->expects($expect_invalidate ? $this->once() : $this->never())->method('reset');
    $container = new ContainerBuilder();
    $container->set('asset.query_string', $query_string);
    \Drupal::setContainer($container);

    $class_resolver = $this->createMock(ClassResolverInterface::class);
    $class_resolver->method('getInstanceFromDefinition')->with(CivicthemeColorManager::class)->willReturn($resolves_manager ? $this->createColorManager($tags_invalidator) : new \stdClass());

    $theme_handler = $this->createMock(ThemeHandlerInterface::class);
    $theme_handler->method('getDefault')->willReturn('drevops');

    // Act.
    new ThemeColorSubscriber($class_resolver, $theme_handler)->onSave($event);
  }

  /**
   * Data provider for testOnSave().
   */
  public static function dataProviderOnSave(): \Iterator {
    yield 'colors changed on the default theme' => ['drevops.settings', TRUE, TRUE, TRUE];
    yield 'other config saved' => ['system.site', TRUE, TRUE, FALSE];
    yield 'other theme settings saved' => ['olivero.settings', TRUE, TRUE, FALSE];
    yield 'colors unchanged' => ['drevops.settings', FALSE, TRUE, FALSE];
    yield 'resolver returns another class' => ['drevops.settings', TRUE, FALSE, FALSE];
  }

  /**
   * Tests that the subscriber listens to config saves.
   */
  public function testGetSubscribedEvents(): void {
    // Act.
    $events = ThemeColorSubscriber::getSubscribedEvents();

    // Assert.
    $this->assertSame([ConfigEvents::SAVE => 'onSave'], $events);
  }

  /**
   * Builds a colour manager whose collaborators have nothing to purge.
   *
   * The manager and its stylesheet generator are final, so they are built
   * without their constructors and only the properties used on invalidation
   * are set.
   */
  protected function createColorManager(CacheTagsInvalidatorInterface $tags_invalidator): CivicthemeColorManager {
    $file_system = $this->createMock(FileSystemInterface::class);
    $file_system->method('realpath')->willReturn('/nonexistent/css-variables.');
    $generator = new CivicthemeStylesheetGenerator($file_system);

    $manager_class = new \ReflectionClass(CivicthemeColorManager::class);
    $manager = $manager_class->newInstanceWithoutConstructor();
    $manager_class->getProperty('stylesheetGenerator')->setValue($manager, $generator);
    $manager_class->getProperty('cacheTagsInvalidator')->setValue($manager, $tags_invalidator);

    return $manager;
  }

}
