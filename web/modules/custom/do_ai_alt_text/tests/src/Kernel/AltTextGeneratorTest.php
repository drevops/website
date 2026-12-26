<?php

declare(strict_types=1);

namespace Drupal\Tests\do_ai_alt_text\Kernel;

use Drupal\do_ai_alt_text\AltTextGenerator;
use Drupal\do_ai_alt_text\Exception\AltTextGenerationException;
use Drupal\field\Entity\FieldConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\Tests\do_ai_alt_text\Traits\AiProviderStubTrait;
use Drupal\Tests\do_ai_alt_text\Traits\ImageMediaCreationTrait;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for AltTextGenerator against real entities.
 */
#[CoversClass(AltTextGenerator::class)]
#[Group('do_ai_alt_text')]
#[RunTestsInSeparateProcesses]
class AltTextGeneratorTest extends KernelTestBase {

  use AiProviderStubTrait;
  use ImageMediaCreationTrait;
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
    'key',
    'ai',
    'ai_image_alt_text',
    'do_ai_alt_text',
  ];

  /**
   * Alt text the stubbed provider answers with.
   */
  const GENERATED_ALT = 'A generated description.';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['field', 'system', 'image', 'media', 'ai_image_alt_text']);

    $this->container->set('ai_image_alt_text.provider', $this->createAiProviderHelper($this->createAiProvider(self::GENERATED_ALT)));
  }

  /**
   * Tests which alt texts are replaced and saved.
   */
  public function testRegenerateForMedia(): void {
    // The alt text of the image and the thumbnail's copy of it are replaced.
    $this->createMediaType('image', ['id' => 'test_image', 'label' => 'Image']);
    $image_field = $this->getSourceFieldName('test_image');
    $media = $this->createImageMedia('test_image', $image_field, 'Hand written alt text.');
    $this->assertSame('Hand written alt text.', $media->get('thumbnail')->alt);

    $this->assertSame(1, $this->generator()->regenerateForMedia($media));
    $this->assertSame(self::GENERATED_ALT, Media::load($media->id())->get($image_field)->alt);
    $this->assertSame(self::GENERATED_ALT, Media::load($media->id())->get('thumbnail')->alt);
    // The read-only thumbnail base field must never reach the provider.
    $this->assertSame(1, $this->chatCalls);

    // Every value of a multi-value image field is described.
    $this->addImageField('test_image', 'field_extra_images', 2);
    $media = $this->createImageMedia('test_image', $image_field, 'Hand written alt text.');
    $media->set('field_extra_images', [
      ['target_id' => $this->createImageFile()->id(), 'alt' => 'First.'],
      ['target_id' => $this->createImageFile()->id(), 'alt' => 'Second.'],
    ]);
    $media->save();

    $this->assertSame(3, $this->generator()->regenerateForMedia($media));
    $reloaded = Media::load($media->id());
    $this->assertSame(self::GENERATED_ALT, $reloaded->get('field_extra_images')->get(0)->get('alt')->getValue());
    $this->assertSame(self::GENERATED_ALT, $reloaded->get('field_extra_images')->get(1)->get('alt')->getValue());

    // Only the source field's text reaches the thumbnail.
    $this->createMediaType('file', ['id' => 'test_file', 'label' => 'File']);
    $this->addImageField('test_file', 'field_file_images', 1);
    $media = $this->createFileMedia(['field_file_images' => ['target_id' => $this->createImageFile()->id(), 'alt' => 'Hand written alt text.']]);
    $thumbnail_alt = $media->get('thumbnail')->alt;

    $this->assertSame(1, $this->generator()->regenerateForMedia($media));
    $this->assertSame($thumbnail_alt, Media::load($media->id())->get('thumbnail')->alt);
  }

  /**
   * Tests that media with nothing to describe never reach the provider.
   */
  public function testRegenerateForMediaSkipsMedia(): void {
    $this->createMediaType('image', ['id' => 'test_image', 'label' => 'Image']);
    $this->createMediaType('file', ['id' => 'test_file', 'label' => 'File']);
    $image_field = $this->getSourceFieldName('test_image');

    $missing_file = $this->createImageMedia('test_image', $image_field, 'Hand written alt text.');
    File::load($missing_file->get($image_field)->target_id)->delete();

    $not_an_image = $this->createImageMedia('test_image', $image_field, 'Hand written alt text.');
    $file = File::load($not_an_image->get($image_field)->target_id);
    $this->assertInstanceOf(File::class, $file);
    $file->setMimeType('application/pdf');
    $file->save();

    $cases = [
      'media type without images' => $this->createFileMedia(),
      'missing file' => $missing_file,
      'file that is not an image' => $not_an_image,
    ];

    foreach ($cases as $label => $media) {
      $this->container->get('entity_type.manager')->getStorage('media')->resetCache();
      $media = Media::load($media->id());
      $this->assertInstanceOf(Media::class, $media, $label);

      $this->assertSame(0, $this->generator()->regenerateForMedia($media), $label);
      $this->assertSame(0, $this->chatCalls, $label);
    }

    // The field setting applies to every item of the type, so this case is
    // last.
    $field = FieldConfig::loadByName('media', 'test_image', $image_field);
    $this->assertInstanceOf(FieldConfig::class, $field);
    $field->setSetting('alt_field', FALSE)->save();
    $media = $this->createImageMedia('test_image', $image_field, 'Hand written alt text.');

    $this->assertSame(0, $this->generator()->regenerateForMedia($media), 'field without an alt text');
    $this->assertSame(0, $this->chatCalls, 'field without an alt text');
  }

  /**
   * Tests that a failure part way through persists nothing.
   */
  public function testRegenerateForMediaLeavesEntityUntouchedOnFailure(): void {
    // Prepare.
    $this->createMediaType('image', ['id' => 'test_image', 'label' => 'Image']);
    $image_field = $this->getSourceFieldName('test_image');
    $this->addImageField('test_image', 'field_extra_images', 1);
    $media = $this->createImageMedia('test_image', $image_field, 'First alt text.');
    $media->set('field_extra_images', ['target_id' => $this->createImageFile()->id(), 'alt' => 'Second alt text.']);
    $media->save();

    // The first image is described before the second one fails, so the write
    // has already started when the run is abandoned.
    $this->chatFailure = new \RuntimeException('Quota exceeded.');
    $this->chatFailsAtCall = 2;

    // Act.
    try {
      $this->generator()->regenerateForMedia($media);
      $this->fail('Expected ' . AltTextGenerationException::class . ' was not thrown.');
    }
    catch (AltTextGenerationException) {
      // Expected; the assertions below prove nothing was persisted.
    }

    // Assert.
    $reloaded = Media::load($media->id());
    $this->assertInstanceOf(Media::class, $reloaded);
    $this->assertSame(2, $this->chatCalls);
    $this->assertSame('First alt text.', $reloaded->get($image_field)->alt);
    $this->assertSame('Second alt text.', $reloaded->get('field_extra_images')->alt);
  }

  /**
   * Creates a media item holding a text file.
   *
   * @param array<string, mixed> $values
   *   Extra field values.
   */
  protected function createFileMedia(array $values = []): MediaInterface {
    $file = File::create(['uri' => 'public://' . $this->randomMachineName() . '.txt']);
    file_put_contents($file->getFileUri(), 'Text.');
    $file->save();

    $media = Media::create(['bundle' => 'test_file', 'name' => 'Document', $this->getSourceFieldName('test_file') => ['target_id' => $file->id()]] + $values);
    $media->save();

    return $media;
  }

  /**
   * Returns the generator under test.
   */
  protected function generator(): AltTextGenerator {
    return $this->container->get('do_ai_alt_text.generator');
  }

}
