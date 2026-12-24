<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\Tests\do_base\Traits\ExportedConfigTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the exported configuration that decides what every visitor can reach.
 */
#[CoversNothing]
#[Group('do_base')]
class PublicAccessConfigTest extends UnitTestCase {

  use ExportedConfigTrait;

  /**
   * Tests the exact permissions of the roles every visitor or user holds.
   */
  #[DataProvider('dataProviderRolePermissions')]
  public function testRolePermissions(string $role_id, array $expected): void {
    // Act.
    $permissions = $this->loadConfig('user.role.' . $role_id . '.yml')['permissions'];

    // Assert.
    $this->assertSame($expected, $permissions);
  }

  /**
   * Data provider for testRolePermissions.
   */
  public static function dataProviderRolePermissions(): \Iterator {
    yield 'anonymous' => ['anonymous', ['access content', 'view media']];
    yield 'authenticated' => ['authenticated', ['access content', 'delete own files', 'use text format webform_default', 'view media']];
  }

  /**
   * Tests that the sample webforms accept no submissions and have no page.
   */
  #[DataProvider('dataProviderSampleWebformIsClosed')]
  public function testSampleWebformIsClosed(string $webform_id): void {
    // Act.
    $webform = $this->loadConfig('webform.webform.' . $webform_id . '.yml');

    // Assert.
    $this->assertSame('closed', $webform['status']);
    $this->assertFalse($webform['settings']['page']);
  }

  /**
   * Data provider for testSampleWebformIsClosed.
   */
  public static function dataProviderSampleWebformIsClosed(): \Iterator {
    yield 'enquiry' => ['civictheme_enquiry'];
    yield 'feedback' => ['civictheme_feedback'];
  }

  /**
   * Tests that no Google tag loads on a page whose URL holds a preview token.
   */
  public function testGoogleTagSkipsPreviewLinks(): void {
    // Prepare.
    $container_ids = $this->loadBundleNames('google_tag.container');

    foreach ($container_ids as $container_id) {
      // Act.
      $condition = $this->loadConfig('google_tag.container.' . $container_id . '.yml')['conditions']['request_path'] ?? [];

      // Assert.
      $this->assertSame(['id' => 'request_path', 'negate' => TRUE, 'pages' => '/preview-link/*'], $condition, $container_id);
    }
  }

}
