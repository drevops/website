<?php

declare(strict_types=1);

namespace Drupal\Tests\drevops\Unit;

use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the field helpers that need no container.
 */
#[CoversNothing]
#[Group('drevops')]
class FieldsIncludeTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    require_once dirname(__DIR__, 3) . '/includes/fields.inc';
  }

  /**
   * Tests stripping markup from plain text values.
   */
  #[DataProvider('dataProviderPlainText')]
  public function testPlainText(?string $value, ?string $expected): void {
    $this->assertSame($expected, _drevops_plain_text($value));
  }

  /**
   * Data provider for testPlainText.
   */
  public static function dataProviderPlainText(): \Iterator {
    yield 'no value' => [NULL, NULL];
    yield 'plain' => ['Step one', 'Step one'];
    yield 'markup' => ['<strong>Step</strong> one', 'Step one'];
  }

}
