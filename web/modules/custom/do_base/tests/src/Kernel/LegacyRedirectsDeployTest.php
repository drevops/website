<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Kernel;

use Drupal\Core\Language\LanguageInterface;
use Drupal\redirect\Entity\Redirect;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the deploy hook that creates redirects from legacy addresses.
 */
#[Group('do_base')]
#[RunTestsInSeparateProcesses]
class LegacyRedirectsDeployTest extends DoBaseKernelTestBase {

  /**
   * Expected redirect targets, keyed by source path.
   */
  protected const EXPECTED = [
    'about' => 'internal:/about-us',
    'blog/becoming-maintainers-drupal-driver-and-drupal-extension' => 'internal:/blog/becoming-maintainers-drupal-driver-and-drupal-extension-projects',
    'contact-0' => 'internal:/contact',
    'contact-us' => 'internal:/contact',
    'home' => 'internal:/',
    'privacy' => 'internal:/privacy-policy',
    'vortex-1390-photon-whats-release' => 'internal:/blog/vortex-1390-photon-whats-release',
  ];

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'link',
    'language',
    'views',
    'path_alias',
    'redirect',
    'drupal_helpers',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('redirect');
    $this->installConfig(['redirect']);

    require_once dirname(__DIR__, 3) . '/do_base.deploy.php';
  }

  /**
   * Tests that every legacy address permanently redirects to its page.
   */
  public function testCreatesPermanentRedirects(): void {
    // Act.
    do_base_deploy_create_legacy_redirects();

    // Assert.
    $this->assertSame(static::EXPECTED, $this->redirectTargets());

    foreach (Redirect::loadMultiple() as $redirect) {
      $this->assertSame(301, (int) $redirect->getStatusCode());
    }
  }

  /**
   * Tests that a second run creates no duplicates.
   */
  public function testSecondRunCreatesNothing(): void {
    // Act.
    do_base_deploy_create_legacy_redirects();
    do_base_deploy_create_legacy_redirects();

    // Assert.
    $this->assertCount(count(static::EXPECTED), Redirect::loadMultiple());
    $this->assertSame(static::EXPECTED, $this->redirectTargets());
  }

  /**
   * Tests that a redirect that already exists keeps its target.
   */
  public function testExistingRedirectIsKept(): void {
    // Prepare.
    $redirect = Redirect::create();
    $redirect->setSource('about');
    $redirect->setRedirect('team');
    $redirect->setLanguage(LanguageInterface::LANGCODE_NOT_SPECIFIED);
    $redirect->setStatusCode(302);
    $redirect->save();

    // Act.
    do_base_deploy_create_legacy_redirects();

    // Assert.
    $this->assertCount(count(static::EXPECTED), Redirect::loadMultiple());
    $this->assertSame(['about' => 'internal:/team'] + static::EXPECTED, $this->redirectTargets());
  }

  /**
   * Returns the target URI of every redirect, keyed and sorted by source path.
   *
   * @return array<string, string>
   *   Target URIs keyed by source path.
   */
  protected function redirectTargets(): array {
    $targets = [];

    foreach (Redirect::loadMultiple() as $redirect) {
      $targets[$redirect->getSource()['path']] = $redirect->getRedirect()['uri'];
    }

    ksort($targets);

    return $targets;
  }

}
