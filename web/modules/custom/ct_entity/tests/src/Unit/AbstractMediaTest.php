<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\Core\Entity\EntityInterface;
use Drupal\ct_entity\Entity\Media\AbstractMedia;
use Drupal\ct_entity\Entity\Media\Document;
use Drupal\file\FileInterface;
use Drupal\media\MediaSourceInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the source file helpers every media bundle class shares.
 */
#[CoversClass(AbstractMedia::class)]
#[Group('ct_entity')]
class AbstractMediaTest extends UnitTestCase {

  /**
   * Tests reading the source field name from the media source.
   */
  #[DataProvider('dataProviderGetSourceFieldName')]
  public function testGetSourceFieldName(array $configuration, string $expected): void {
    $source = $this->createMock(MediaSourceInterface::class);
    $source->method('getConfiguration')->willReturn($configuration);

    $media = $this->getMockBuilder(Document::class)->disableOriginalConstructor()->onlyMethods(['getSource'])->getMock();
    $media->method('getSource')->willReturn($source);

    $this->assertSame($expected, $media->getSourceFieldName());
  }

  /**
   * Data provider for testGetSourceFieldName.
   */
  public static function dataProviderGetSourceFieldName(): \Iterator {
    yield 'configured' => [['source_field' => 'field_c_m_document'], 'field_c_m_document'];
    yield 'not configured' => [[], ''];
  }

  /**
   * Tests resolving the file the source field points at.
   */
  #[DataProvider('dataProviderGetSourceFile')]
  public function testGetSourceFile(string $field_name, bool $has_field, ?string $referenced, bool $expected): void {
    $file = $this->createMock(FileInterface::class);
    $other = $this->createMock(EntityInterface::class);

    $media = $this->getMockBuilder(Document::class)->disableOriginalConstructor()->onlyMethods(['getSourceFieldName', 'hasField', 'getFieldReferencedEntity'])->getMock();
    $media->method('getSourceFieldName')->willReturn($field_name);
    $media->method('hasField')->with($field_name)->willReturn($has_field);
    $media->method('getFieldReferencedEntity')->with($field_name)->willReturn(match ($referenced) {
      'file' => $file,
      'other' => $other,
      default => NULL,
    });

    $this->assertSame($expected ? $file : NULL, $media->getSourceFile());
  }

  /**
   * Data provider for testGetSourceFile.
   */
  public static function dataProviderGetSourceFile(): \Iterator {
    yield 'file' => ['field_c_m_document', TRUE, 'file', TRUE];
    yield 'not a file' => ['field_c_m_oembed_video', TRUE, 'other', FALSE];
    yield 'empty field' => ['field_c_m_document', TRUE, NULL, FALSE];
    yield 'field missing' => ['field_c_m_document', FALSE, 'file', FALSE];
    yield 'no source field' => ['', FALSE, 'file', FALSE];
  }

}
