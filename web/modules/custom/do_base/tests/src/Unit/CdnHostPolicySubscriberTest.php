<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\csp\Csp;
use Drupal\csp\CspEvents;
use Drupal\csp\Event\PolicyAlterEvent;
use Drupal\do_base\EventSubscriber\CdnHostPolicySubscriber;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests that host-wide CDN sources are removed from the script directives.
 */
#[CoversClass(CdnHostPolicySubscriber::class)]
#[Group('do_base')]
class CdnHostPolicySubscriberTest extends DoBaseUnitTestBase {

  /**
   * Tests the sources each directive keeps.
   *
   * @param array<string, string[]> $directives
   *   Source lists keyed by directive name.
   * @param array<string, string[]|false> $expected
   *   Expected source lists keyed by directive name; FALSE for no directive.
   */
  #[DataProvider('dataProviderOnPolicyAlter')]
  public function testOnPolicyAlter(array $directives, array $expected): void {
    // Prepare.
    $policy = new Csp();

    foreach ($directives as $name => $sources) {
      $policy->setDirective($name, $sources);
    }

    // Act.
    new CdnHostPolicySubscriber()->onPolicyAlter(new PolicyAlterEvent($policy, new Response()));

    // Assert.
    foreach ($expected as $name => $sources) {
      $this->assertSame($sources !== FALSE, $policy->hasDirective($name), $name);

      if ($sources !== FALSE) {
        $this->assertSame($sources, $policy->getDirective($name), $name);
      }
    }
  }

  /**
   * Data provider for testOnPolicyAlter().
   */
  public static function dataProviderOnPolicyAlter(): \Iterator {
    $path = 'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/';

    yield 'hosts removed from both script directives' => [
      [
        'script-src' => [Csp::POLICY_SELF, 'https://cdnjs.cloudflare.com', $path, 'https://cdn.jsdelivr.net', 'https://unpkg.com'],
        'script-src-elem' => [Csp::POLICY_SELF, 'https://cdnjs.cloudflare.com', $path],
      ],
      [
        'script-src' => [Csp::POLICY_SELF, $path],
        'script-src-elem' => [Csp::POLICY_SELF, $path],
      ],
    ];
    yield 'scheme-less hosts removed' => [
      ['script-src' => [Csp::POLICY_SELF, 'cdnjs.cloudflare.com', 'cdn.jsdelivr.net', 'unpkg.com']],
      ['script-src' => [Csp::POLICY_SELF]],
    ];
    yield 'paths and other hosts kept' => [
      ['script-src' => [Csp::POLICY_SELF, $path, 'https://www.google.com']],
      ['script-src' => [Csp::POLICY_SELF, $path, 'https://www.google.com']],
    ];
    yield 'style directives untouched' => [
      ['style-src' => [Csp::POLICY_SELF, 'https://cdnjs.cloudflare.com']],
      ['style-src' => [Csp::POLICY_SELF, 'https://cdnjs.cloudflare.com']],
    ];
    yield 'absent directive not created' => [
      [],
      ['script-src' => FALSE, 'script-src-elem' => FALSE],
    ];
  }

  /**
   * Tests that the subscriber runs after the csp module's own alters.
   */
  public function testGetSubscribedEvents(): void {
    // Act.
    $events = CdnHostPolicySubscriber::getSubscribedEvents();

    // Assert.
    $this->assertSame(CspEvents::POLICY_ALTER, CdnHostPolicySubscriber::POLICY_ALTER);
    $this->assertSame([CspEvents::POLICY_ALTER => ['onPolicyAlter', -100]], $events);
  }

}
