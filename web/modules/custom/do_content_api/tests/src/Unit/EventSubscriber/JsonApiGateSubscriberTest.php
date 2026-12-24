<?php

declare(strict_types=1);

namespace Drupal\Tests\do_content_api\Unit\EventSubscriber;

use Drupal\Core\Session\AccountInterface;
use Drupal\do_content_api\EventSubscriber\JsonApiGateSubscriber;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Tests for JsonApiGateSubscriber.
 */
#[CoversClass(JsonApiGateSubscriber::class)]
#[Group('do_content_api')]
class JsonApiGateSubscriberTest extends UnitTestCase {

  /**
   * Tests that only unauthorised JSON:API requests are denied.
   */
  #[DataProvider('dataProviderOnRequest')]
  public function testOnRequest(string $method, string $route, bool $has_permission, bool $expect_denied): void {
    // Prepare.
    $request = Request::create('/jsonapi/node/civictheme_page', $method);
    $request->attributes->set('_route', $route);

    $event = $this->createMock(RequestEvent::class);
    $event->method('getRequest')->willReturn($request);

    $account = $this->createMock(AccountInterface::class);
    $account->method('hasPermission')->with('use content authoring api')->willReturn($has_permission);

    $subscriber = new JsonApiGateSubscriber($account);

    // Act + Assert.
    if ($expect_denied) {
      $this->expectException(AccessDeniedHttpException::class);
      $subscriber->onRequest($event);
      return;
    }

    $subscriber->onRequest($event);
    // Reaching this point means the request was allowed through unmodified.
    $this->addToAssertionCount(1);
  }

  /**
   * Data provider for testOnRequest().
   */
  public static function dataProviderOnRequest(): \Iterator {
    yield 'read on a non-jsonapi route is ignored' => ['GET', 'entity.node.canonical', FALSE, FALSE];
    yield 'read on jsonapi without permission is denied' => ['GET', 'jsonapi.node--civictheme_page.collection', FALSE, TRUE];
    yield 'read on jsonapi with permission is allowed' => ['GET', 'jsonapi.node--civictheme_page.collection', TRUE, FALSE];
    yield 'entry point without permission is denied' => ['GET', 'jsonapi.resource_list', FALSE, TRUE];
    yield 'write on a non-jsonapi route is ignored' => ['POST', 'system.admin_content', FALSE, FALSE];
    yield 'write on jsonapi without permission is denied' => ['POST', 'jsonapi.node--civictheme_page.collection', FALSE, TRUE];
    yield 'write on jsonapi with permission is allowed' => ['POST', 'jsonapi.node--civictheme_page.collection', TRUE, FALSE];
    yield 'delete on jsonapi without permission is denied' => ['DELETE', 'jsonapi.node--civictheme_page.individual', FALSE, TRUE];
  }

  /**
   * Tests that the gate runs on the request event after routing.
   */
  public function testGetSubscribedEvents(): void {
    // Act.
    $events = JsonApiGateSubscriber::getSubscribedEvents();

    // Assert.
    $this->assertSame([KernelEvents::REQUEST => ['onRequest', 30]], $events);
  }

}
