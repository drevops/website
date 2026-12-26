<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Kernel;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\csp\Csp;
use Drupal\ct_entity\Entity\Node\Page;
use Drupal\do_base\Hook\PageAttachmentsHook;
use Drupal\do_base\NavigationScriptHash;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaInterface;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;

/**
 * Tests what is attached to every page of the site.
 *
 * The hook is driven directly with the route match set per case, so each page
 * it recognises is reachable without a rendered response.
 */
#[Group('do_base')]
#[RunTestsInSeparateProcesses]
class PageAttachmentsTest extends DoBaseKernelTestBase {

  use UserCreationTrait;

  /**
   * Machine name of the media type holding banner backgrounds.
   */
  protected const string MEDIA_TYPE = 'civictheme_image';

  /**
   * Machine name of the media type holding SVG banner backgrounds.
   */
  protected const string ICON_MEDIA_TYPE = 'civictheme_icon';

  /**
   * Image style the banner paints its background with.
   */
  protected const string IMAGE_STYLE = 'banner_background';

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
    'csp',
    'ct_entity',
    'do_base',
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
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['field', 'system', 'image', 'media', 'node']);

    $style = ImageStyle::create(['name' => static::IMAGE_STYLE, 'label' => 'Banner background']);
    $style->addImageEffect([
      'id' => 'image_scale',
      'data' => ['width' => 1600],
    ]);
    $style->save();

    NodeType::create(['type' => Page::BUNDLE, 'name' => 'Page'])->save();
    $this->createImageMediaType();
    $this->createIconMediaType();
    $this->createBannerBackgroundField();
    $this->setUpCurrentUser([], ['access content', 'view media']);
  }

  /**
   * Tests the content security policy sources attached to a page.
   */
  public function testPolicySources(): void {
    // Prepare.
    $this->setRoute('entity.node.canonical', ['node' => $this->createPage($this->createImageMedia())]);
    $template = file_get_contents($this->root . '/core/modules/navigation/layouts/navigation.html.twig');
    $found = preg_match('#<script>(.*?)</script>#s', (string) $template, $matches);

    // Act.
    $attachments = $this->attach();

    // Assert.
    $this->assertSame([Csp::POLICY_UNSAFE_INLINE], $attachments['#attached']['csp_nonce']['script']);
    $this->assertContains('csp/nonce', $attachments['#attached']['library']);
    // Exactly 1 script hash is allowed, with a fallback source.
    $this->assertSame([[Csp::POLICY_UNSAFE_INLINE]], array_values($attachments['#attached']['csp_hash']['script-src-elem']));
    // The template is the one core ships, so a core release that restructures
    // it fails here instead of only logging a warning.
    $this->assertSame(1, $found, 'The navigation layout is expected to render one inline script.');
    $this->assertSame('sha256-' . base64_encode(hash('sha256', $matches[1], TRUE)), array_key_first($attachments['#attached']['csp_hash']['script-src-elem']));

    // A site without the policy module gets no policy attachments.
    $modules = $this->createMock(ModuleHandlerInterface::class);
    $modules->method('moduleExists')->willReturn(FALSE);
    $hook = new PageAttachmentsHook(
      $this->container->get('current_route_match'),
      $this->container->get('entity_type.manager'),
      $modules,
      $this->container->get(NavigationScriptHash::class),
    );
    $attachments = [];
    $hook->attach($attachments);

    $this->assertArrayHasKey('html_head_link', $attachments['#attached'], 'The rest of the hook is expected to run without the policy module.');
    $this->assertArrayNotHasKey('csp_nonce', $attachments['#attached']);
    $this->assertArrayNotHasKey('csp_hash', $attachments['#attached']);
  }

  /**
   * Tests which pages preload the banner background.
   */
  public function testBannerBackgroundPreload(): void {
    /** @var array<string, array{0: string, 1: string, 2?: array<string, mixed>}> $preloaded */
    $preloaded = [
      'the node page' => ['entity.node.canonical', 'node'],
      'an older revision' => ['entity.node.revision', 'node_revision'],
      'the latest draft' => ['entity.node.latest_version', 'node'],
      'a preview link' => ['entity.node.preview_link', 'node', ['_preview_link_route' => TRUE]],
    ];
    $page = $this->createPage($this->createImageMedia());

    foreach ($preloaded as $label => $case) {
      $this->setRoute($case[0], [$case[1] => $page], $case[2] ?? []);

      $link = $this->attach()['#attached']['html_head_link'][0][0];

      $this->assertSame(['rel' => 'preload', 'as' => 'image', 'fetchpriority' => 'high'], array_diff_key($link, ['href' => NULL]), $label);
      $this->assertStringContainsString('/styles/' . static::IMAGE_STYLE . '/', $link['href'], $label);
    }

    /** @var array<string, array{string, array<string, \Drupal\node\NodeInterface>}> $not_preloaded */
    $not_preloaded = [
      'the edit form' => ['entity.node.edit_form', ['node' => $page]],
      'the delete form' => ['entity.node.delete_form', ['node' => $page]],
      'the revision list' => ['entity.node.version_history', ['node' => $page]],
      'a devel tab' => ['entity.node.devel_load', ['node' => $page]],
      'a page with no node behind it' => ['system.admin_content', []],
      'a page without a background' => ['entity.node.canonical', ['node' => $this->createPage()]],
      // An SVG has no image style derivative, so the banner draws the original.
      'an SVG background' => ['entity.node.canonical', ['node' => $this->createPage($this->createIconMedia())]],
    ];

    foreach ($not_preloaded as $label => [$route_name, $parameters]) {
      $this->setRoute($route_name, $parameters);

      $this->assertArrayNotHasKey('html_head_link', $this->attach()['#attached'], $label);
    }

    $unpublished = $this->createImageMedia();
    $unpublished->setUnpublished()->save();
    $this->setRoute('entity.node.canonical', ['node' => $this->createPage($unpublished)]);
    $attachments = $this->attach();

    $this->assertArrayNotHasKey('html_head_link', $attachments['#attached'], 'an unpublished background');
    $this->assertContains('media:' . $unpublished->id(), $attachments['#cache']['tags'], 'Publishing the background invalidates the page.');
  }

  /**
   * Tests that the alter removes the generator tag and nothing else.
   */
  public function testGeneratorTagIsRemoved(): void {
    $generator = [['#tag' => 'meta', '#attributes' => ['name' => 'Generator', 'content' => 'Drupal 11 (https://www.drupal.org)']], 'system_meta_generator'];
    $viewport = [['#tag' => 'meta', '#attributes' => ['name' => 'viewport', 'content' => 'width=device-width']], 'viewport'];
    $charset = [['#tag' => 'meta', '#attributes' => ['charset' => 'utf-8']], 'system_meta_content_type'];

    $cases = [
      'generator among other tags' => [[$charset, $generator, $viewport], ['system_meta_content_type', 'viewport']],
      'generator alone' => [[$generator], []],
      'no generator' => [[$charset, $viewport], ['system_meta_content_type', 'viewport']],
      'nothing attached' => [[], []],
    ];

    foreach ($cases as $label => [$head, $expected]) {
      $attachments = ['#attached' => ['html_head' => $head]];

      $this->alter($attachments);

      $this->assertSame($expected, array_values(array_map(static fn(array $element): string => $element[1], $attachments['#attached']['html_head'])), $label);
    }

    $attachments = ['#attached' => ['library' => ['core/drupal']]];
    $this->alter($attachments);
    $this->assertSame(['#attached' => ['library' => ['core/drupal']]], $attachments, 'attachments without a head');
  }

  /**
   * Runs the alter hook over the given attachments.
   *
   * @param array<mixed> $attachments
   *   The attachments to alter.
   */
  protected function alter(array &$attachments): void {
    $hook = $this->container->get(PageAttachmentsHook::class);

    if (!$hook instanceof PageAttachmentsHook) {
      throw new \UnexpectedValueException('The hook is expected to be registered as a service.');
    }

    $hook->alter($attachments);
  }

  /**
   * Runs the hook over an empty set of attachments.
   *
   * The hook is taken from the container, so the wiring it is registered with
   * is asserted alongside its behaviour.
   *
   * @return array<string, array<string, mixed>>
   *   The attachments the hook has added to.
   */
  protected function attach(): array {
    $hook = $this->container->get(PageAttachmentsHook::class);

    if (!$hook instanceof PageAttachmentsHook) {
      throw new \UnexpectedValueException('The hook is expected to be registered as a service.');
    }

    $attachments = [];
    $hook->attach($attachments);

    return $attachments;
  }

  /**
   * Puts a request for the given route on the stack.
   *
   * @param string $route_name
   *   Name of the route being visited.
   * @param array<string, mixed> $parameters
   *   Upcast route parameters, keyed by name.
   * @param array<string, mixed> $options
   *   Options the route carries.
   */
  protected function setRoute(string $route_name, array $parameters = [], array $options = []): void {
    // A route match only carries the parameters its path declares.
    $path = '/test' . implode('', array_map(static fn(string $name): string => '/{' . $name . '}', array_keys($parameters)));

    $route = new Route($path);
    foreach ($options as $name => $value) {
      $route->setOption($name, $value);
    }

    $request = Request::create($path);
    $request->attributes->set(RouteObjectInterface::ROUTE_NAME, $route_name);
    $request->attributes->set(RouteObjectInterface::ROUTE_OBJECT, $route);
    foreach ($parameters as $name => $value) {
      $request->attributes->set($name, $value);
    }

    $requests = $this->container->get('request_stack');
    $current = $requests->getCurrentRequest();
    // The kernel started a session on the request it booted with, and the test
    // base clears that session on the current request as it tears down.
    if ($current !== NULL && $current->hasSession()) {
      $request->setSession($current->getSession());
    }

    $requests->push($request);
  }

  /**
   * Creates a page, optionally carrying a banner background.
   */
  protected function createPage(?MediaInterface $background = NULL): NodeInterface {
    $node = Node::create([
      'type' => Page::BUNDLE,
      'title' => '[TEST] Page',
      'field_c_n_banner_background' => $background instanceof MediaInterface ? ['target_id' => $background->id()] : NULL,
    ]);
    $node->save();

    return $node;
  }

  /**
   * Creates a media item wrapping an image file.
   */
  protected function createImageMedia(): MediaInterface {
    $media = Media::create([
      'bundle' => static::MEDIA_TYPE,
      'name' => '[TEST] Banner Background',
      'field_c_m_image' => ['target_id' => $this->createImageFile()->id(), 'alt' => '[TEST] Background'],
    ]);
    $media->save();

    return $media;
  }

  /**
   * Creates a file entity around a copy of a core fixture.
   */
  protected function createImageFile(): FileInterface {
    $uri = 'public://' . $this->randomMachineName() . '.png';
    file_put_contents($uri, (string) file_get_contents($this->root . '/core/tests/fixtures/files/image-1.png'));

    $file = File::create(['uri' => $uri]);
    $file->setPermanent();
    $file->save();

    return $file;
  }

  /**
   * Creates a media item wrapping an SVG file.
   */
  protected function createIconMedia(): MediaInterface {
    $uri = 'public://' . $this->randomMachineName() . '.svg';
    file_put_contents($uri, '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"><rect width="16" height="16"/></svg>');

    $file = File::create(['uri' => $uri]);
    $file->setPermanent();
    $file->save();

    $media = Media::create([
      'bundle' => static::ICON_MEDIA_TYPE,
      'name' => '[TEST] Banner Background SVG',
      'field_c_m_icon' => ['target_id' => $file->id()],
    ]);
    $media->save();

    return $media;
  }

  /**
   * Creates the media type banner backgrounds live in.
   */
  protected function createImageMediaType(): void {
    $media_type = MediaType::create([
      'id' => static::MEDIA_TYPE,
      'label' => 'Image',
      'source' => 'image',
    ]);
    $media_type->save();

    FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_c_m_image',
      'type' => 'image',
    ])->save();

    FieldConfig::create([
      'entity_type' => 'media',
      'bundle' => static::MEDIA_TYPE,
      'field_name' => 'field_c_m_image',
      'label' => 'Image',
      'settings' => ['alt_field' => TRUE, 'file_extensions' => 'png jpg svg'],
    ])->save();

    $media_type->set('source_configuration', ['source_field' => 'field_c_m_image'])->save();
  }

  /**
   * Creates the media type SVG banner backgrounds live in.
   */
  protected function createIconMediaType(): void {
    $media_type = MediaType::create([
      'id' => static::ICON_MEDIA_TYPE,
      'label' => 'Icon',
      'source' => 'file',
    ]);
    $media_type->save();

    FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_c_m_icon',
      'type' => 'file',
    ])->save();

    FieldConfig::create([
      'entity_type' => 'media',
      'bundle' => static::ICON_MEDIA_TYPE,
      'field_name' => 'field_c_m_icon',
      'label' => 'File',
      'settings' => ['file_extensions' => 'svg'],
    ])->save();

    $media_type->set('source_configuration', ['source_field' => 'field_c_m_icon'])->save();
  }

  /**
   * Adds the banner background field pages carry.
   */
  protected function createBannerBackgroundField(): void {
    FieldStorageConfig::create([
      'entity_type' => 'node',
      'field_name' => 'field_c_n_banner_background',
      'type' => 'entity_reference',
      'settings' => ['target_type' => 'media'],
    ])->save();

    FieldConfig::create([
      'entity_type' => 'node',
      'bundle' => Page::BUNDLE,
      'field_name' => 'field_c_n_banner_background',
      'label' => 'Banner background',
      'settings' => [
        'handler' => 'default:media',
        'handler_settings' => ['target_bundles' => [static::ICON_MEDIA_TYPE => static::ICON_MEDIA_TYPE, static::MEDIA_TYPE => static::MEDIA_TYPE]],
      ],
    ])->save();
  }

}
