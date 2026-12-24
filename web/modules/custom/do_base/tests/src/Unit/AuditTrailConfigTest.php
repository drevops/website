<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Tests\do_base\Traits\ExportedConfigTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the exported configuration of the audit trail and login history.
 */
#[CoversNothing]
#[Group('do_base')]
class AuditTrailConfigTest extends DoBaseUnitTestBase {

  use ExportedConfigTrait;

  /**
   * Tests that records are capped in the database and copied to the log.
   */
  public function testRecordsAreStoredAndCopied(): void {
    $this->assertSame(100000, $this->loadConfig('admin_audit_trail.settings.yml')['admin_audit_trail_row_limit']);
    $this->assertSame('hybrid', $this->loadConfig('admin_audit_trail_logger.settings.yml')['mode']);
  }

  /**
   * Tests that only administrators hold each permission.
   */
  #[DataProvider('dataProviderPermissionIsConfinedToAdministrators')]
  public function testPermissionIsConfinedToAdministrators(string $permission): void {
    $this->assertSame(['administrator'], $this->loadRolesWithPermission($permission));
  }

  /**
   * Data provider for testPermissionIsConfinedToAdministrators.
   */
  public static function dataProviderPermissionIsConfinedToAdministrators(): \Iterator {
    yield 'read the audit trail' => ['access admin audit trail'];
    yield 'configure the audit trail' => ['configure admin audit trail'];
    yield 'read every login history' => ['view all login histories'];
    yield 'read own login history' => ['view own login history'];
    yield 'configure login history' => ['administer login history'];
  }

}
