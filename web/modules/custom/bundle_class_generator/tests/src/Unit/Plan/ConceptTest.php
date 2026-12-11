<?php

declare(strict_types=1);

namespace Drupal\Tests\bundle_class_generator\Unit\Plan;

use Drupal\bundle_class_generator\Plan\Concept;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the concept description.
 */
#[CoversClass(Concept::class)]
#[Group('bundle_class_generator')]
class ConceptTest extends UnitTestCase {

  /**
   * Tests the entity types a concept covers.
   *
   * @param array<string, array<string, string>> $methods
   *   Field names keyed by method name and then by entity type ID.
   * @param list<string> $expected
   *   The expected entity type IDs.
   */
  #[DataProvider('dataProviderEntityTypes')]
  public function testEntityTypes(array $methods, array $expected): void {
    // Prepare.
    $concept = new Concept('Banner', Concept::SHARED, '[TEST] banner', $methods);

    // Act.
    $entity_types = $concept->entityTypes();

    // Assert.
    $this->assertSame($expected, $entity_types);
  }

  /**
   * Data provider for testEntityTypes.
   */
  public static function dataProviderEntityTypes(): \Iterator {
    yield 'no methods' => [[], []];
    yield 'single entity type' => [['Title' => ['node' => 'field_title']], ['node']];
    yield 'first-use order' => [
      [
        'Title' => ['paragraph' => 'field_p_title', 'node' => 'field_n_title'],
        'Image' => ['node' => 'field_n_image', 'media' => 'field_m_image'],
      ],
      ['paragraph', 'node', 'media'],
    ];
  }

  /**
   * Tests the default description of a concept name.
   */
  #[DataProvider('dataProviderDefaultDescription')]
  public function testDefaultDescription(string $name, string $expected): void {
    $this->assertSame($expected, Concept::defaultDescription($name));
  }

  /**
   * Data provider for testDefaultDescription.
   */
  public static function dataProviderDefaultDescription(): \Iterator {
    yield 'empty' => ['', ''];
    yield 'single word' => ['Banner', 'banner'];
    yield 'several words' => ['BannerAppearance', 'banner appearance'];
    yield 'long name' => ['CallToActionLink', 'call to action link'];
    yield 'digits' => ['Card2Column', 'card2 column'];
  }

}
