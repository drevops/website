<?php

declare(strict_types=1);

namespace Drupal\Tests\do_feed\Unit\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\ct_entity\Entity\Paragraph\Content;
use Drupal\do_entity\Entity\Paragraph\AutomatedList;
use Drupal\do_feed\FeedUrlBuilder;
use Drupal\do_feed\Hook\PreprocessParagraphHook;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests for PreprocessParagraphHook.
 */
#[CoversClass(PreprocessParagraphHook::class)]
#[Group('do_feed')]
class PreprocessParagraphHookTest extends UnitTestCase {

  /**
   * The hook instance under test.
   */
  protected PreprocessParagraphHook $hook;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->with('path_prefix')->willReturn('feed');

    $config_factory = $this->createMock(ConfigFactoryInterface::class);
    $config_factory->method('get')->with('do_feed.settings')->willReturn($config);

    $url_builder = new FeedUrlBuilder($config_factory);
    $this->hook = new PreprocessParagraphHook($url_builder);
  }

  /**
   * Tests that the RSS button links to the alias of the list's slug.
   */
  #[DataProvider('dataProviderRssButtonInjectedWhenSlugSet')]
  public function testRssButtonInjectedWhenSlugSet(string $slug, string $expected_url): void {
    $paragraph = $this->createMock(AutomatedList::class);
    $paragraph->method('getFeedSlug')->willReturn($slug);

    $variables = ['paragraph' => $paragraph];
    $this->hook->preprocessParagraph($variables);

    $this->assertArrayHasKey('footer', $variables);
    $this->assertEquals('inline_template', $variables['footer']['#type']);
    $this->assertStringContainsString('RSS Feed', $variables['footer']['#template']);
    $this->assertStringContainsString("civictheme:button", $variables['footer']['#template']);
    $this->assertEquals($expected_url, $variables['footer']['#context']['url']);
  }

  /**
   * Data provider for testRssButtonInjectedWhenSlugSet.
   */
  public static function dataProviderRssButtonInjectedWhenSlugSet(): \Iterator {
    yield 'blog' => ['blog', '/feed/blog'];
    yield 'news' => ['news', '/feed/news'];
  }

  /**
   * Tests that no RSS button is injected when slug is empty.
   */
  public function testNoRssButtonWhenSlugEmpty(): void {
    $paragraph = $this->createMock(AutomatedList::class);
    $paragraph->method('getFeedSlug')->willReturn(NULL);

    $variables = ['paragraph' => $paragraph];
    $this->hook->preprocessParagraph($variables);

    $this->assertArrayNotHasKey('footer', $variables);
  }

  /**
   * Tests that paragraphs other than automated lists are skipped.
   */
  #[DataProvider('dataProviderSkipsOtherValues')]
  public function testSkipsOtherValues(bool $is_paragraph): void {
    $variables = ['paragraph' => $is_paragraph ? $this->createMock(Content::class) : 'not_a_paragraph'];
    $this->hook->preprocessParagraph($variables);

    $this->assertArrayNotHasKey('footer', $variables);
  }

  /**
   * Data provider for testSkipsOtherValues.
   */
  public static function dataProviderSkipsOtherValues(): \Iterator {
    yield 'another paragraph type' => [TRUE];
    yield 'not a paragraph' => [FALSE];
  }

}
