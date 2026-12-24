<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Kernel;

use Drupal\ct_entity\Entity\Node\Page;
use Drupal\do_base\Hook\MetatagsAlterHook;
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

/**
 * Tests the image and text resolved for a page's share card.
 *
 * The hook is driven directly rather than through a rendered page, so each
 * branch of the resolver is reachable on its own. The rendered end of this
 * lives in the Behat feature.
 */
#[Group('do_base')]
#[RunTestsInSeparateProcesses]
class MetatagsAlterHookTest extends DoBaseKernelTestBase {

  use UserCreationTrait;

  /**
   * Machine name of the media type holding shareable images.
   */
  protected const MEDIA_TYPE = 'civictheme_image';

  /**
   * Site name asserted against.
   */
  protected const SITE_NAME = '[TEST] DrevOps';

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
    'ct_entity',
    'do_base',
  ];

  /**
   * The hook under test.
   */
  protected MetatagsAlterHook $hook;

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

    $this->config('system.site')->set('name', static::SITE_NAME)->save();

    // The site uses a focal point effect, which needs a module this test does
    // not install. Only the resulting dimensions matter here, so a core effect
    // producing the same size stands in for it.
    $style = ImageStyle::create(['name' => 'social_share', 'label' => 'Social share']);
    $style->addImageEffect([
      'id' => 'image_scale_and_crop',
      'data' => ['width' => 1200, 'height' => 630],
    ]);
    $style->save();

    NodeType::create(['type' => Page::BUNDLE, 'name' => 'Page'])->save();
    $this->createImageMediaType();
    $this->createThumbnailField();
    $this->setUpCurrentUser([], ['access content', 'view media']);

    $this->hook = new MetatagsAlterHook(
      $this->container->get('entity_type.manager'),
      $this->container->get('config.factory'),
      $this->container->get('extension.list.module'),
    );
  }

  /**
   * Tests the card image resolved for a page.
   */
  public function testCardImage(): void {
    // A thumbnail becomes the card image, sized by the image style.
    $metatags = [];
    $this->alter($metatags, $this->createPage($this->createImageMedia($this->createImageFile(), '[TEST] A thumbnail')));

    $this->assertStringContainsString('/styles/social_share/', $metatags['og_image']);
    $this->assertMatchesRegularExpression('#^https?://#', $metatags['og_image']);
    $this->assertSame($metatags['og_image'], $metatags['twitter_cards_image']);
    $this->assertSame('1200', $metatags['og_image_width']);
    $this->assertSame('630', $metatags['og_image_height']);
    $this->assertSame('[TEST] A thumbnail', $metatags['og_image_alt']);
    $this->assertSame('[TEST] A thumbnail', $metatags['twitter_cards_image_alt']);

    // A page without a usable thumbnail gets the site image.
    $unpublished = $this->createImageMedia($this->createImageFile(), '[TEST] Unpublished');
    $unpublished->setUnpublished()->save();
    // The image field is required on the media form, so only an item created
    // around that form has no image.
    $empty = Media::create(['bundle' => static::MEDIA_TYPE, 'name' => '[TEST] Empty Media']);
    $empty->save();

    $nodes = [
      'no entity' => NULL,
      'unpublished thumbnail' => $this->createPage($unpublished),
      'no image toolkit can derive an svg' => $this->createPage($this->createImageMedia($this->createImageFile('svg'), '[TEST] Unusable')),
      'the file is recorded but not present' => $this->createPage($this->createImageMedia($this->createImageFile('png', FALSE), '[TEST] Unusable')),
      'the field exists but is empty' => $this->createPage(),
      'the bundle has no thumbnail field' => $this->createNodeWithoutThumbnailField(),
      'thumbnail without an image' => $this->createPage($empty),
    ];

    foreach ($nodes as $label => $node) {
      $metatags = [];
      $this->alter($metatags, $node);

      $this->assertFallbackImage($metatags, $label);
    }
  }

  /**
   * Tests that a card image chosen by hand is left alone.
   */
  public function testCardImageChosenByHand(): void {
    $chosen = 'https://example.com/chosen.png';

    // An image chosen for Open Graph is used for X as well.
    $metatags = ['og_image' => $chosen];
    $this->alter($metatags);

    $this->assertSame($chosen, $metatags['og_image']);
    $this->assertSame($chosen, $metatags['twitter_cards_image'], 'The choice is expected to carry over to the tag that has none.');
    $this->assertArrayNotHasKey('og_image_width', $metatags);
    $this->assertArrayNotHasKey('og_image_height', $metatags);
    $this->assertArrayNotHasKey('og_image_alt', $metatags);
    $this->assertArrayNotHasKey('twitter_cards_image_alt', $metatags);

    // An image chosen for X alone leaves Open Graph with the resolved image.
    $metatags = ['twitter_cards_image' => $chosen];
    $this->alter($metatags);

    $this->assertSame($chosen, $metatags['twitter_cards_image']);
    $this->assertStringEndsWith('/assets/social-share.jpg', $metatags['og_image']);
    $this->assertArrayNotHasKey('twitter_cards_image_alt', $metatags);
  }

  /**
   * Tests the social title and description resolved for a page.
   */
  public function testSocialText(): void {
    // The social tags take the page's own title and description.
    $metatags = ['title' => '[TEST] A title', 'description' => '[TEST] A description'];
    $this->alter($metatags);

    $this->assertSame('[TEST] A title', $metatags['og_title']);
    $this->assertSame('[TEST] A title', $metatags['twitter_cards_title']);
    $this->assertSame('[TEST] A description', $metatags['og_description']);
    $this->assertSame('[TEST] A description', $metatags['twitter_cards_description']);

    // Text chosen by hand is left alone.
    $chosen = [
      'og_title' => 'title',
      'og_description' => 'description',
      'twitter_cards_title' => 'og_title',
      'twitter_cards_description' => 'og_description',
    ];

    foreach ($chosen as $tag => $source) {
      $metatags = [$source => '[TEST] Derived', $tag => '[TEST] Chosen'];
      $this->alter($metatags);

      $this->assertSame('[TEST] Chosen', $metatags[$tag], $tag);
    }

    // A page without a title or description gets no social text.
    $metatags = [];
    $this->alter($metatags);

    $this->assertArrayNotHasKey('og_title', $metatags);
    $this->assertArrayNotHasKey('og_description', $metatags);
    $this->assertArrayNotHasKey('twitter_cards_title', $metatags);
    $this->assertArrayNotHasKey('twitter_cards_description', $metatags);
  }

  /**
   * Tests the image in an article's structured data.
   */
  public function testArticleStructuredData(): void {
    // Metatag prepends a host to the Open Graph and Twitter tags only, so the
    // structured data needs an absolute URL.
    $metatags = ['schema_article_type' => 'Article'];
    $this->alter($metatags);

    $image = unserialize($metatags['schema_article_image'], ['allowed_classes' => FALSE]);
    $this->assertIsArray($image);
    $this->assertSame('ImageObject', $image['@type']);
    $this->assertSame($metatags['og_image'], $image['url']);
    $this->assertMatchesRegularExpression('#^https?://#', $image['url']);

    // A page without article markup gets no article image.
    $metatags = [];
    $this->alter($metatags);
    $this->assertArrayNotHasKey('schema_article_image', $metatags);

    // An article image chosen by hand is left alone.
    $metatags = ['schema_article_type' => 'Article', 'schema_article_image' => 'chosen'];
    $this->alter($metatags);
    $this->assertSame('chosen', $metatags['schema_article_image']);
  }

  /**
   * Runs the hook over the given tags.
   */
  protected function alter(array &$metatags, ?NodeInterface $node = NULL): void {
    $context = ['entity' => $node];
    $this->hook->alter($metatags, $context);
  }

  /**
   * Asserts the tags carry the site-wide image rather than one of their own.
   */
  protected function assertFallbackImage(array $metatags, string $message): void {
    $this->assertStringEndsWith('/modules/custom/do_base/assets/social-share.jpg', $metatags['og_image'], $message);
    // Both networks and schema.org reject a relative image URL.
    $this->assertMatchesRegularExpression('#^https?://#', $metatags['og_image'], $message);
    $this->assertSame($metatags['og_image'], $metatags['twitter_cards_image'], $message);
    $this->assertSame('1200', $metatags['og_image_width'], $message);
    $this->assertSame('630', $metatags['og_image_height'], $message);
    $this->assertSame(static::SITE_NAME, $metatags['og_image_alt'], $message);
    $this->assertSame(static::SITE_NAME, $metatags['twitter_cards_image_alt'], $message);
  }

  /**
   * Creates a page, optionally carrying a thumbnail.
   */
  protected function createPage(?MediaInterface $thumbnail = NULL): NodeInterface {
    $node = Node::create([
      'type' => Page::BUNDLE,
      'title' => '[TEST] Page',
      'field_c_n_thumbnail' => $thumbnail instanceof MediaInterface ? ['target_id' => $thumbnail->id()] : NULL,
    ]);
    $node->save();

    return $node;
  }

  /**
   * Creates a node of a bundle that has no thumbnail field at all.
   */
  protected function createNodeWithoutThumbnailField(): NodeInterface {
    NodeType::create(['type' => 'bare', 'name' => 'Bare'])->save();

    $node = Node::create(['type' => 'bare', 'title' => '[TEST] Bare Page']);
    $node->save();

    return $node;
  }

  /**
   * Creates a media item wrapping an image file.
   */
  protected function createImageMedia(FileInterface $file, string $alt): MediaInterface {
    $media = Media::create([
      'bundle' => static::MEDIA_TYPE,
      'name' => '[TEST] Media',
      'field_c_m_image' => ['target_id' => $file->id(), 'alt' => $alt],
    ]);
    $media->save();

    return $media;
  }

  /**
   * Creates a file entity, optionally without writing the file itself.
   */
  protected function createImageFile(string $extension = 'png', bool $write_file = TRUE): FileInterface {
    $uri = 'public://' . $this->randomMachineName() . '.' . $extension;

    if ($write_file) {
      $contents = $extension === 'svg'
        ? '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630"></svg>'
        : (string) file_get_contents($this->root . '/core/tests/fixtures/files/image-1.png');

      file_put_contents($uri, $contents);
    }

    $file = File::create(['uri' => $uri]);
    $file->setPermanent();
    $file->save();

    return $file;
  }

  /**
   * Creates the media type shareable images live in.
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
   * Adds the thumbnail field pages carry.
   */
  protected function createThumbnailField(): void {
    FieldStorageConfig::create([
      'entity_type' => 'node',
      'field_name' => 'field_c_n_thumbnail',
      'type' => 'entity_reference',
      'settings' => ['target_type' => 'media'],
    ])->save();

    FieldConfig::create([
      'entity_type' => 'node',
      'bundle' => Page::BUNDLE,
      'field_name' => 'field_c_n_thumbnail',
      'label' => 'Thumbnail',
      'settings' => [
        'handler' => 'default:media',
        'handler_settings' => ['target_bundles' => [static::MEDIA_TYPE => static::MEDIA_TYPE]],
      ],
    ])->save();
  }

}
