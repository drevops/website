<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\do_base\Hook\LibraryInfoAlterHook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Yaml\Yaml;

/**
 * Tests the library definitions this site alters.
 *
 * The hook is driven directly, so each extension it recognises is reachable on
 * its own. That the editing area then loads no remote font is asserted against
 * a running site.
 */
#[Group('do_base')]
class LibraryInfoAlterHookTest extends DoBaseUnitTestBase {

  /**
   * Library CKEditor 5 builds from every theme's editor stylesheets.
   */
  protected const string EDITOR_LIBRARY = 'internal.drupal.ckeditor5.stylesheets';

  /**
   * Path the base theme is installed at.
   */
  protected const string BASE_THEME_PATH = 'themes/contrib/civictheme';

  /**
   * Path the sub-theme is installed at.
   */
  protected const string SUB_THEME_PATH = 'themes/custom/drevops';

  /**
   * Tests that the base theme's editor stylesheets are dropped.
   */
  public function testBaseThemeEditorStylesheetsAreDropped(): void {
    // Prepare.
    $libraries = $this->editorLibrary();

    // Act.
    $this->hook()->alter($libraries, 'ckeditor5');

    // Assert.
    $this->assertSame([
      '/' . static::SUB_THEME_PATH . '/dist/styles.editor.css',
      '/' . static::SUB_THEME_PATH . '/dist/styles.variables.css',
    ], array_keys($libraries[static::EDITOR_LIBRARY]['css']['theme']));
  }

  /**
   * Tests that the options of the stylesheets that remain are kept.
   */
  public function testRemainingStylesheetsKeepTheirOptions(): void {
    // Prepare.
    $libraries = $this->editorLibrary();
    $libraries[static::EDITOR_LIBRARY]['css']['theme']['/' . static::SUB_THEME_PATH . '/dist/styles.editor.css'] = ['weight' => 10];

    // Act.
    $this->hook()->alter($libraries, 'ckeditor5');

    // Assert.
    $this->assertSame(['weight' => 10], $libraries[static::EDITOR_LIBRARY]['css']['theme']['/' . static::SUB_THEME_PATH . '/dist/styles.editor.css']);
  }

  /**
   * Tests that a stylesheet outside the base theme's own files is kept.
   *
   * @param string $path
   *   Path the stylesheet is keyed by.
   */
  #[DataProvider('dataProviderStylesheetOutsideTheBaseThemeIsKept')]
  public function testStylesheetOutsideTheBaseThemeIsKept(string $path): void {
    // Prepare.
    $libraries = $this->editorLibrary();
    $libraries[static::EDITOR_LIBRARY]['css']['theme'][$path] = [];

    // Act.
    $this->hook()->alter($libraries, 'ckeditor5');

    // Assert.
    $this->assertArrayHasKey($path, $libraries[static::EDITOR_LIBRARY]['css']['theme']);
  }

  /**
   * Data provider for testStylesheetOutsideTheBaseThemeIsKept.
   */
  public static function dataProviderStylesheetOutsideTheBaseThemeIsKept(): \Iterator {
    yield 'a generated file' => ['/sites/default/files/css-variables.civictheme.css'];
    yield 'an external stylesheet' => ['https://example.com/' . self::BASE_THEME_PATH . '/editor.css'];
    yield 'a theme whose name starts the same' => ['/' . self::BASE_THEME_PATH . '_subtheme/dist/styles.editor.css'];
  }

  /**
   * Tests that the stylesheets are left alone without the base theme.
   *
   * A site that drops the base theme has no build of its own to fall back on.
   */
  public function testStylesheetsAreLeftAloneWithoutTheBaseTheme(): void {
    // Prepare.
    $libraries = $this->editorLibrary();
    $expected = $libraries;

    // Act.
    $this->hook(base_theme_exists: FALSE)->alter($libraries, 'ckeditor5');

    // Assert.
    $this->assertSame($expected, $libraries);
  }

  /**
   * Tests that a library list holding no editor stylesheets is left alone.
   *
   * @param array<string, mixed> $libraries
   *   The library definitions as the extension declares them.
   */
  #[DataProvider('dataProviderLibrariesWithoutEditorStylesheetsAreLeftAlone')]
  public function testLibrariesWithoutEditorStylesheetsAreLeftAlone(array $libraries): void {
    // Prepare.
    $expected = $libraries;

    // Act.
    $this->hook()->alter($libraries, 'ckeditor5');

    // Assert.
    $this->assertSame($expected, $libraries);
  }

  /**
   * Data provider for testLibrariesWithoutEditorStylesheetsAreLeftAlone.
   */
  public static function dataProviderLibrariesWithoutEditorStylesheetsAreLeftAlone(): \Iterator {
    yield 'no libraries at all' => [[]];
    yield 'no editor library' => [['ckeditor5' => ['js' => ['ckeditor5.js' => []]]]];
    yield 'editor library without stylesheets' => [[self::EDITOR_LIBRARY => []]];
    yield 'editor library with an empty stylesheet list' => [[self::EDITOR_LIBRARY => ['css' => ['theme' => []]]]];
  }

  /**
   * Tests that the stylesheets of another extension are left alone.
   */
  public function testStylesheetsOfAnotherExtensionAreLeftAlone(): void {
    // Prepare.
    $libraries = $this->editorLibrary();
    $expected = $libraries;

    // Act.
    $this->hook()->alter($libraries, 'civictheme');

    // Assert.
    $this->assertSame($expected, $libraries);
  }

  /**
   * Tests that the extra languages are added to the syntax highlighter.
   */
  public function testLanguagesAreAddedToTheSyntaxHighlighter(): void {
    // Prepare.
    $libraries = ['highlight_js.custom' => ['dependencies' => ['highlight_js/highlight_js']]];

    // Act.
    $this->hook()->alter($libraries, 'highlight_js');

    // Assert.
    $this->assertSame([
      'highlight_js/highlight_js',
      'do_base/highlight_js.apache',
      'do_base/highlight_js.gherkin',
      'do_base/highlight_js.nginx',
    ], $libraries['highlight_js.custom']['dependencies']);
  }

  /**
   * Tests that each added language is defined as a library of this module.
   *
   * @param string $language
   *   The highlight.js language name.
   */
  #[DataProvider('dataProviderLanguageLibraryIsDefined')]
  public function testLanguageLibraryIsDefined(string $language): void {
    // Prepare.
    $libraries = Yaml::parseFile(dirname(__DIR__, 3) . '/do_base.libraries.yml');

    // Assert.
    $this->assertArrayHasKey('highlight_js.' . $language, $libraries);
    $url = 'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/languages/' . $language . '.min.js';
    $this->assertSame([$url], array_keys($libraries['highlight_js.' . $language]['js']));
    $this->assertSame('external', $libraries['highlight_js.' . $language]['js'][$url]['type']);
    $this->assertStringStartsWith('sha384-', $libraries['highlight_js.' . $language]['js'][$url]['attributes']['integrity']);
    $this->assertSame('anonymous', $libraries['highlight_js.' . $language]['js'][$url]['attributes']['crossorigin']);
    $this->assertSame(['highlight_js/highlight_js.js'], $libraries['highlight_js.' . $language]['dependencies']);
  }

  /**
   * Data provider for testLanguageLibraryIsDefined.
   */
  public static function dataProviderLanguageLibraryIsDefined(): \Iterator {
    yield 'apache' => ['apache'];
    yield 'gherkin' => ['gherkin'];
    yield 'nginx' => ['nginx'];
  }

  /**
   * Tests that every CDN script highlight_js loads carries an integrity hash.
   *
   * The definitions are read from the module, so a release that moves a script
   * to another version fails here instead of loading it unchecked.
   */
  public function testHighlighterScriptsCarryIntegrity(): void {
    // Prepare.
    $libraries = Yaml::parseFile(dirname(__DIR__, 5) . '/contrib/highlight_js/highlight_js.libraries.yml');

    // Act.
    $this->hook()->alter($libraries, 'highlight_js');

    // Assert.
    $scripts = $libraries['highlight_js.js']['js'];
    $this->assertNotEmpty($scripts);

    foreach ($scripts as $url => $options) {
      $this->assertStringStartsWith('sha384-', $options['attributes']['integrity'] ?? '', $url);
      $this->assertSame('anonymous', $options['attributes']['crossorigin'], $url);
    }
  }

  /**
   * Tests that libraries holding no custom highlighter bundle are left alone.
   *
   * @param array<string, mixed> $libraries
   *   The library definitions as the extension declares them.
   * @param string $extension
   *   The extension declaring the libraries.
   */
  #[DataProvider('dataProviderLibrariesWithoutTheCustomBundleAreLeftAlone')]
  public function testLibrariesWithoutTheCustomBundleAreLeftAlone(array $libraries, string $extension): void {
    // Prepare.
    $expected = $libraries;

    // Act.
    $this->hook()->alter($libraries, $extension);

    // Assert.
    $this->assertSame($expected, $libraries);
  }

  /**
   * Data provider for testLibrariesWithoutTheCustomBundleAreLeftAlone.
   */
  public static function dataProviderLibrariesWithoutTheCustomBundleAreLeftAlone(): \Iterator {
    yield 'the highlighter without the custom bundle' => [['highlight_js.other' => ['dependencies' => []]], 'highlight_js'];
    yield 'another extension with a library of that name' => [['highlight_js.custom' => ['dependencies' => []]], 'civictheme'];
  }

  /**
   * Tests that the media library card fixes load with the admin theme's own.
   */
  public function testMediaLibraryFixesLoadWithTheAdminTheme(): void {
    // Prepare.
    $libraries = ['media_library' => ['css' => ['theme' => ['css/components/media-library.css' => []]]]];

    // Act.
    $this->hook()->alter($libraries, 'default_admin');

    // Assert.
    $this->assertSame(['do_base/media_library'], $libraries['media_library']['dependencies']);
  }

  /**
   * Tests that libraries holding no media library styles are left alone.
   *
   * @param array<string, mixed> $libraries
   *   The library definitions as the extension declares them.
   * @param string $extension
   *   The extension declaring the libraries.
   */
  #[DataProvider('dataProviderLibrariesWithoutMediaLibraryStylesAreLeftAlone')]
  public function testLibrariesWithoutMediaLibraryStylesAreLeftAlone(array $libraries, string $extension): void {
    // Prepare.
    $expected = $libraries;

    // Act.
    $this->hook()->alter($libraries, $extension);

    // Assert.
    $this->assertSame($expected, $libraries);
  }

  /**
   * Data provider for testLibrariesWithoutMediaLibraryStylesAreLeftAlone.
   */
  public static function dataProviderLibrariesWithoutMediaLibraryStylesAreLeftAlone(): \Iterator {
    yield 'the admin theme without the library' => [['edit_form' => ['css' => []]], 'default_admin'];
    yield 'another extension with a library of that name' => [['media_library' => ['css' => []]], 'claro'];
  }

  /**
   * Builds the hook under test.
   *
   * @param bool $base_theme_exists
   *   Whether the base theme is installed.
   */
  protected function hook(bool $base_theme_exists = TRUE): LibraryInfoAlterHook {
    $themes = $this->createMock(ThemeExtensionList::class);
    $themes->method('exists')->willReturn($base_theme_exists);
    $themes->method('getPath')->willReturn(static::BASE_THEME_PATH);

    return new LibraryInfoAlterHook($themes);
  }

  /**
   * Builds the editor stylesheet library as CKEditor 5 assembles it.
   *
   * The base theme's stylesheets come first, keyed from the docroot with a
   * leading slash, in the order Ckeditor5Hooks::themeCss() merges them.
   *
   * @return array<string, array<string, array<string, array<string, mixed>>>>
   *   The library definitions of the ckeditor5 extension.
   */
  protected function editorLibrary(): array {
    return [
      static::EDITOR_LIBRARY => [
        'css' => [
          'theme' => [
            '/' . static::BASE_THEME_PATH . '/dist/civictheme.editor.css' => [],
            '/' . static::BASE_THEME_PATH . '/dist/civictheme.variables.css' => [],
            '/' . static::SUB_THEME_PATH . '/dist/styles.editor.css' => [],
            '/' . static::SUB_THEME_PATH . '/dist/styles.variables.css' => [],
          ],
        ],
      ],
    ];
  }

}
