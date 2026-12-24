<?php

declare(strict_types=1);

namespace Drupal\Tests\do_package\Kernel;

use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\do_entity\Entity\Media\Package;
use Drupal\do_package\Hook\PackageAccessHook;
use Drupal\file\FileInterface;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests package access through core media and private file handling.
 */
#[CoversClass(PackageAccessHook::class)]
#[Group('do_package')]
#[RunTestsInSeparateProcesses]
class PackageAccessTest extends PackageKernelTestBase {

  /**
   * Accounts keyed by the audience they stand for.
   *
   * @var array<string, \Drupal\Core\Session\AccountInterface>
   */
  protected array $accounts = [];

  /**
   * A published package.
   */
  protected MediaInterface $package;

  /**
   * The private file the package holds.
   */
  protected FileInterface $packageFile;

  /**
   * A published media item of another file bundle.
   */
  protected MediaInterface $document;

  /**
   * The public file the document holds.
   */
  protected FileInterface $documentFile;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $document_type = $this->createMediaType('file', ['id' => 'document', 'label' => 'Document']);
    $document_field = $this->sourceFieldName($document_type);

    $this->packageFile = $this->createFile(PackageAccessHook::DIRECTORY . 'test.zip');
    $this->package = $this->createPackage($this->packageFile);

    $this->documentFile = $this->createFile('public://documents/test.txt');
    $this->document = Media::create(['bundle' => 'document', 'name' => '[TEST] Document', $document_field => $this->documentFile->id(), 'uid' => 1]);
    $this->document->save();

    $anonymous_role = Role::load(RoleInterface::ANONYMOUS_ID);
    $this->assertInstanceOf(RoleInterface::class, $anonymous_role);
    $this->grantPermissions($anonymous_role, ['view media']);

    $this->accounts = [
      'site_administrator' => $this->createAccount([PackageAccessHook::PERMISSION, 'view media', 'administer media']),
      'content_api' => $this->createAccount([PackageAccessHook::PERMISSION, 'view media', 'create media', 'view own unpublished media']),
      'content_author' => $this->createAccount(['view media', 'create media', 'update any media', 'delete any media', 'view all media revisions', 'access media overview']),
      'anonymous' => new AnonymousUserSession(),
    ];
  }

  /**
   * Tests access to operations on media and package files.
   */
  public function testEntityAccess(): void {
    /** @var array<string, array{string, string, bool}> $operations */
    $operations = [
      'site administrator views' => ['site_administrator', 'view', TRUE],
      'site administrator updates' => ['site_administrator', 'update', TRUE],
      'site administrator deletes' => ['site_administrator', 'delete', TRUE],
      'content api service views' => ['content_api', 'view', TRUE],
      'content api service cannot update' => ['content_api', 'update', FALSE],
      'content api service cannot delete' => ['content_api', 'delete', FALSE],
      'content author cannot view' => ['content_author', 'view', FALSE],
      'content author cannot update' => ['content_author', 'update', FALSE],
      'content author cannot delete' => ['content_author', 'delete', FALSE],
      'content author cannot view revisions' => ['content_author', 'view all revisions', FALSE],
      'anonymous cannot view' => ['anonymous', 'view', FALSE],
    ];

    foreach ($operations as $label => [$audience, $operation, $expected]) {
      $this->assertSame($expected, $this->package->access($operation, $this->accounts[$audience]), $label);
    }

    $creators = ['site_administrator' => TRUE, 'content_api' => TRUE, 'content_author' => FALSE, 'anonymous' => FALSE];
    $handler = $this->container->get('entity_type.manager')->getAccessControlHandler('media');

    foreach ($creators as $audience => $expected) {
      $this->assertSame($expected, $handler->createAccess(Package::BUNDLE, $this->accounts[$audience]), $audience . ' creates');
    }

    // Media of other bundles keeps core's access rules.
    $this->assertTrue($this->document->access('view', $this->accounts['anonymous']));
    $this->assertTrue($this->document->access('update', $this->accounts['content_author']));
    $this->assertTrue($this->document->access('delete', $this->accounts['content_author']));

    // An unpublished package is withdrawn from the API service.
    $this->package->setUnpublished()->save();
    $handler->resetCache();
    $this->container->get('entity_type.manager')->getAccessControlHandler('file')->resetCache();

    $this->assertTrue($this->package->access('view', $this->accounts['site_administrator']));
    $this->assertTrue($this->packageFile->access('download', $this->accounts['site_administrator']));
    $this->assertFalse($this->package->access('view', $this->accounts['content_api']));
    $this->assertFalse($this->packageFile->access('download', $this->accounts['content_api']));
  }

  /**
   * Tests downloading the private file of a published package.
   */
  public function testFileDownload(): void {
    $audiences = ['site_administrator' => TRUE, 'content_api' => TRUE, 'content_author' => FALSE, 'anonymous' => FALSE];

    foreach ($audiences as $audience => $expected) {
      $account = $this->accounts[$audience];
      $this->setCurrentUser($account);

      $access = $this->packageFile->access('download', $account);
      $headers = $this->container->get('module_handler')->invokeAll('file_download', [$this->packageFile->getFileUri()]);

      $this->assertSame($expected, $access, $audience);

      if ($expected) {
        $this->assertNotContains(-1, $headers, $audience);
        $this->assertArrayHasKey('Content-Type', $headers, $audience);
      }
      else {
        $this->assertContains(-1, $headers, $audience);
      }
    }
  }

  /**
   * Tests which media and files a query returns to each audience.
   */
  public function testQuery(): void {
    /** @var array<string, array{string, bool, bool}> $queries */
    $queries = [
      'site administrator' => ['site_administrator', TRUE, TRUE],
      'content api service' => ['content_api', TRUE, TRUE],
      'content author' => ['content_author', TRUE, FALSE],
      'anonymous' => ['anonymous', TRUE, FALSE],
      'content author without access checks' => ['content_author', FALSE, TRUE],
    ];
    $media_storage = $this->container->get('entity_type.manager')->getStorage('media');
    $file_storage = $this->container->get('entity_type.manager')->getStorage('file');

    foreach ($queries as $label => [$audience, $access_check, $expected]) {
      $this->setCurrentUser($this->accounts[$audience]);

      $ids = $media_storage->getQuery()->accessCheck($access_check)->execute();
      $this->assertContains((string) $this->document->id(), $ids, 'media: ' . $label);
      $this->assertSame($expected, in_array((string) $this->package->id(), $ids, TRUE), 'media: ' . $label);

      $ids = $file_storage->getQuery()->accessCheck($access_check)->execute();
      $this->assertContains((string) $this->documentFile->id(), $ids, 'file: ' . $label);
      $this->assertSame($expected, in_array((string) $this->packageFile->id(), $ids, TRUE), 'file: ' . $label);
    }

    foreach (['content_api' => TRUE, 'anonymous' => FALSE] as $audience => $expected) {
      $this->setCurrentUser($this->accounts[$audience]);

      foreach (['latestRevision', 'allRevisions'] as $method) {
        $ids = $media_storage->getQuery()->{$method}()->accessCheck(TRUE)->execute();
        $this->assertContains((string) $this->document->id(), $ids, $method . ': ' . $audience);
        $this->assertSame($expected, in_array((string) $this->package->id(), $ids, TRUE), $method . ': ' . $audience);
      }
    }
  }

  /**
   * Creates a regular account holding the given permissions.
   */
  protected function createAccount(array $permissions): AccountInterface {
    $account = $this->createUser($permissions);
    $this->assertInstanceOf(AccountInterface::class, $account);

    return $account;
  }

}
