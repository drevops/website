<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that SVG media display their own artwork.
 */
#[Group('do_base')]
#[RunTestsInSeparateProcesses]
class SvgMediaHookTest extends DoBaseKernelTestBase {

  /**
   * Machine name of the file-source media type.
   */
  protected const string MEDIA_TYPE = 'civictheme_icon';

  /**
   * Machine name of the media type's source field.
   */
  protected const string SOURCE_FIELD = 'field_c_m_icon';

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
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['field', 'system', 'image', 'media']);

    $this->createFileMediaType();
  }

  /**
   * Tests which file a media item uses as its thumbnail.
   */
  public function testThumbnail(): void {
    $cases = [
      'an SVG is its own thumbnail' => ['svg', TRUE],
      'a text file gets a placeholder' => ['txt', FALSE],
    ];

    foreach ($cases as $label => [$extension, $is_own_thumbnail]) {
      $file = $this->createSourceFile($extension);
      $thumbnail = $this->createMedia($file)->get('thumbnail')->entity;

      $this->assertInstanceOf(FileInterface::class, $thumbnail, $label);
      $this->assertSame($is_own_thumbnail, $thumbnail->getFileUri() === $file->getFileUri(), $label);
    }

    // A placeholder thumbnail is replaced when the item is saved.
    $file = $this->createSourceFile('svg');
    $media = $this->createMedia($file);
    $media->set('thumbnail', ['target_id' => $this->createSourceFile('png')->id()]);
    $media->save();

    $this->assertSame($file->id(), $media->get('thumbnail')->target_id);
  }

  /**
   * Tests how a thumbnail renders through an image style.
   */
  public function testThumbnailRendering(): void {
    $cases = [
      'an SVG renders the original file' => ['svg', FALSE],
      'a placeholder renders through the style' => ['txt', TRUE],
    ];

    foreach ($cases as $label => [$extension, $is_styled]) {
      $markup = $this->renderThumbnail($this->createSourceFile($extension));

      $this->assertStringContainsString('<img', $markup, $label);
      $this->assertSame($is_styled, str_contains($markup, '/styles/thumbnail/'), $label);
    }

    // An SVG rendered without its style is sized by the style.
    $sizes = [
      'a wide SVG scales to the style width' => ['0 0 1600 700', 'width="100" height="44"'],
      'a square SVG scales to the style box' => ['0 0 588 588', 'width="100" height="100"'],
      'a small SVG is not upscaled' => ['0 0 16 16', 'width="16" height="16"'],
    ];

    foreach ($sizes as $label => [$viewbox, $expected]) {
      $this->assertStringContainsString($expected, $this->renderThumbnail($this->createSourceFile('svg', $viewbox)), $label);
    }

    $this->assertStringNotContainsString('width=', $this->renderThumbnail($this->createSourceFile('svg', '')), 'an SVG without a viewBox gets no size');
  }

  /**
   * Renders the thumbnail of a new media item through the thumbnail style.
   */
  protected function renderThumbnail(FileInterface $file): string {
    $build = $this->createMedia($file)->get('thumbnail')->view(['type' => 'image', 'settings' => ['image_style' => 'thumbnail']]);

    return (string) $this->container->get('renderer')->renderInIsolation($build);
  }

  /**
   * Creates a media item around a file.
   */
  protected function createMedia(FileInterface $file): MediaInterface {
    $media = Media::create([
      'bundle' => static::MEDIA_TYPE,
      'name' => '[TEST] Media',
      static::SOURCE_FIELD => ['target_id' => $file->id()],
    ]);
    $media->save();

    return $media;
  }

  /**
   * Creates a file with the given extension.
   *
   * @param string $extension
   *   Extension of the file.
   * @param string $viewbox
   *   The 'viewBox' an SVG declares, or an empty string for none.
   */
  protected function createSourceFile(string $extension, string $viewbox = '0 0 16 16'): FileInterface {
    $uri = 'public://' . $this->randomMachineName() . '.' . $extension;
    $attribute = $viewbox === '' ? '' : ' viewBox="' . $viewbox . '"';
    file_put_contents($uri, $extension === 'svg' ? '<svg xmlns="http://www.w3.org/2000/svg"' . $attribute . '/>' : 'test');

    $file = File::create(['uri' => $uri]);
    $file->setPermanent();
    $file->save();

    return $file;
  }

  /**
   * Creates a media type whose items wrap a plain file.
   */
  protected function createFileMediaType(): void {
    $media_type = MediaType::create([
      'id' => static::MEDIA_TYPE,
      'label' => 'Icon',
      'source' => 'file',
    ]);
    $media_type->save();

    FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => static::SOURCE_FIELD,
      'type' => 'file',
    ])->save();

    FieldConfig::create([
      'entity_type' => 'media',
      'bundle' => static::MEDIA_TYPE,
      'field_name' => static::SOURCE_FIELD,
      'label' => 'File',
      'settings' => ['file_extensions' => 'svg txt'],
    ])->save();

    $media_type->set('source_configuration', ['source_field' => static::SOURCE_FIELD])->save();
  }

}
