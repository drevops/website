<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\Tests\do_base\Traits\ExportedConfigTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the exported captcha configuration.
 */
#[CoversNothing]
#[Group('do_base')]
class CaptchaConfigTest extends UnitTestCase {

  use ExportedConfigTrait;

  /**
   * Tests that a token issued for another hostname is rejected.
   */
  public function testHostnameIsVerified(): void {
    $this->assertTrue($this->loadConfig('recaptcha_v3.settings.yml')['verify_hostname']);
  }

  /**
   * Tests that the default and every action fall back to the image challenge.
   */
  public function testFallbackChallenge(): void {
    // Prepare.
    $action_ids = $this->loadBundleNames('recaptcha_v3.recaptcha_v3_action');

    // Assert.
    $this->assertSame('image_captcha/Image', $this->loadConfig('recaptcha_v3.settings.yml')['default_challenge']);

    foreach ($action_ids as $action_id) {
      $this->assertSame('image_captcha/Image', $this->loadConfig('recaptcha_v3.recaptcha_v3_action.' . $action_id . '.yml')['challenge'], $action_id);
    }
  }

  /**
   * Tests the exact forms that an enabled captcha point protects.
   */
  public function testEnabledCaptchaPoints(): void {
    // Prepare.
    $enabled = [];

    // Act.
    foreach ($this->loadBundleNames('captcha.captcha_point') as $point_id) {
      $point = $this->loadConfig('captcha.captcha_point.' . $point_id . '.yml');

      if ($point['status'] === TRUE) {
        $enabled[$point['formId']] = $point['captchaType'];
      }
    }

    ksort($enabled);

    // Assert.
    $this->assertSame([
      'user_login_form' => 'recaptcha_v3/recaptcha3',
      'user_pass' => 'recaptcha_v3/recaptcha3',
      'webform_submission_contact_form' => 'recaptcha_v3/recaptcha3',
    ], $enabled);
  }

  /**
   * Tests that only user administrators reach the forms without a captcha.
   */
  public function testFormsWithoutCaptchaAreRestricted(): void {
    $this->assertSame('admin_only', $this->loadConfig('user.settings.yml')['register']);
    $this->assertSame(['administrator'], $this->loadRolesWithPermission('access user contact forms'));
    $this->assertSame(['administrator', 'civictheme_site_administrator'], $this->loadRolesWithPermission('administer users'));
  }

}
