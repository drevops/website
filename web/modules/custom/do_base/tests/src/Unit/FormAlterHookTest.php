<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Core\Form\FormStateInterface;
use Drupal\do_base\Hook\FormAlterHook;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that the reCAPTCHA v3 guard is attached only where it applies.
 */
#[CoversClass(FormAlterHook::class)]
#[Group('do_base')]
class FormAlterHookTest extends DoBaseUnitTestBase {

  /**
   * Tests which forms get the guard library.
   *
   * @param array<string, mixed> $form
   *   The form before the alter.
   * @param bool $expect_guard
   *   Whether the guard library is expected to be attached.
   */
  #[DataProvider('dataProviderAlter')]
  public function testAlter(array $form, bool $expect_guard): void {
    // Prepare.
    $expected = $form;

    if ($expect_guard) {
      $expected['#attached']['library'][] = 'do_base/recaptcha_v3_guard';
    }

    // Act.
    new FormAlterHook()->alter($form, $this->createMock(FormStateInterface::class));

    // Assert.
    $this->assertSame($expected, $form);
  }

  /**
   * Data provider for testAlter().
   */
  public static function dataProviderAlter(): \Iterator {
    yield 'no captcha' => [['name' => []], FALSE];
    yield 'captcha without a type' => [['captcha' => []], FALSE];
    yield 'non-v3 captcha' => [['captcha' => ['#captcha_type' => 'image_captcha/Image']], FALSE];
    yield 'v3 captcha' => [['captcha' => ['#captcha_type' => 'recaptcha_v3/default']], TRUE];
  }

}
