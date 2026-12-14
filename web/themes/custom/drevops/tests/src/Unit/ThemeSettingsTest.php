<?php

declare(strict_types=1);

namespace Drupal\Tests\drevops\Unit;

use Drupal\civictheme\CivicthemeConfigImporter;
use Drupal\civictheme\CivicthemeConfigManager;
use Drupal\Core\Config\ConfigFactory;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Form\FormState;
use Drupal\Core\Theme\ActiveTheme;
use Drupal\Core\Theme\ThemeManager;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the sticky header option the theme adds to its settings form.
 */
#[Group('drevops')]
#[RunTestsInSeparateProcesses]
class ThemeSettingsTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $theme = $this->createMock(ActiveTheme::class);
    $theme->method('getName')->willReturn('drevops');
    $theme_manager = $this->createMock(ThemeManager::class);
    $theme_manager->method('getActiveTheme')->willReturn($theme);
    $importer = new \ReflectionClass(CivicthemeConfigImporter::class)->newInstanceWithoutConstructor();
    $settings_provider = new class() {

      /**
       * Returns a stored value for the sticky header setting only.
       */
      public function getSetting(string $key, string $theme): ?bool {
        return $key === 'components.header.is_sticky' ? TRUE : NULL;
      }

    };
    $config_manager = new CivicthemeConfigManager($this->createMock(ConfigFactory::class), $theme_manager, $this->createMock(ThemeExtensionList::class), $importer, $settings_provider);

    $class_resolver = $this->createMock(ClassResolverInterface::class);
    $class_resolver->method('getInstanceFromDefinition')->with(CivicthemeConfigManager::class)->willReturn($config_manager);

    $container = new ContainerBuilder();
    $container->set('class_resolver', $class_resolver);
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);

    require_once dirname(__DIR__, 3) . '/theme-settings.php';
  }

  /**
   * Tests that the option is added only when the form has a header section.
   *
   * @param array<string, mixed> $form
   *   The form before the alter.
   * @param bool $expect_option
   *   Whether the sticky option is expected under the header section.
   */
  #[DataProvider('dataProviderFormAlter')]
  public function testFormAlter(array $form, bool $expect_option): void {
    // Prepare.
    $form_state = new FormState();

    // Act.
    drevops_form_system_theme_settings_alter($form, $form_state);

    // Assert.
    if (!$expect_option) {
      $this->assertArrayNotHasKey('is_sticky', $form['components']['header'] ?? []);

      return;
    }

    $this->assertSame('checkbox', $form['components']['header']['is_sticky']['#type']);
    $this->assertTrue($form['components']['header']['is_sticky']['#default_value']);
  }

  /**
   * Data provider for testFormAlter().
   */
  public static function dataProviderFormAlter(): \Iterator {
    yield 'with a header section' => [['components' => ['header' => []]], TRUE];
    yield 'without a header section' => [['components' => []], FALSE];
    yield 'without any components' => [[], FALSE];
  }

}
