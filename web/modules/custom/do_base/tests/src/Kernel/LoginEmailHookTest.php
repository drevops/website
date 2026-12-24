<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Kernel;

use Drupal\Core\Test\AssertMailTrait;
use Drupal\do_base\Hook\LoginEmailHook;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\LoginFinalizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that a login emails the site address.
 */
#[CoversClass(LoginEmailHook::class)]
#[Group('do_base')]
#[RunTestsInSeparateProcesses]
class LoginEmailHookTest extends DoBaseKernelTestBase {

  use AssertMailTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'system_mail_failure_test',
    'do_base',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->config('system.site')->set('name', '[TEST] Site')->set('mail', 'owner@example.com')->save();
  }

  /**
   * Tests the email a login sends and that a failed delivery is silent.
   */
  public function testLogin(): void {
    // Prepare.
    $account = $this->createUser([], 'test_editor');

    // Act.
    $this->container->get(LoginFinalizer::class)->finalizeLogin($account);

    // Assert.
    $mails = $this->getMails(['id' => 'do_base_user_login']);
    $this->assertCount(1, $mails);
    $this->assertSame('owner@example.com', $mails[0]['to']);
    $this->assertSame('test_editor logged in to [TEST] Site', $mails[0]['subject']);
    $this->assertStringContainsString('User: test_editor', $mails[0]['body']);
    $this->assertStringContainsString('IP address: 127.0.0.1', $mails[0]['body']);
    $this->assertStringContainsString('/user/' . $account->id(), $mails[0]['body']);

    // Prepare. The mail backend is replaced for the rest of the process, so
    // the failed delivery is last.
    $this->container->get('state')->delete('system.test_mail_collector');
    $this->container->get('messenger')->deleteAll();
    $account = $this->createUser([], 'test_reviewer');
    $GLOBALS['config']['system.mail']['interface']['default'] = 'test_php_mail_failure';
    $this->container->get('config.factory')->reset('system.mail');

    // Act.
    $this->container->get(LoginFinalizer::class)->finalizeLogin($account);

    // Assert.
    $this->assertSame([], $this->getMails());
    $this->assertSame((int) $account->id(), (int) $this->container->get('current_user')->id());
    $this->assertSame([], $this->container->get('messenger')->all());
  }

}
