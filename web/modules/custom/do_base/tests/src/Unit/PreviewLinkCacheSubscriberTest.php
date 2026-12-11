<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit;

use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\do_base\EventSubscriber\PreviewLinkCacheSubscriber;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Route;

/**
 * Tests that preview link responses are kept out of every cache.
 */
#[CoversClass(PreviewLinkCacheSubscriber::class)]
#[Group('do_base')]
class PreviewLinkCacheSubscriberTest extends DoBaseUnitTestBase {

  /**
   * Tests that only a main request on a preview link route is marked.
   *
   * @param int $request_type
   *   The kernel request type.
   * @param \Symfony\Component\Routing\Route|string|null $route
   *   The route object on the request, or NULL for none.
   * @param bool $expect_no_store
   *   Whether the response is expected to be marked as never storable.
   */
  #[DataProvider('dataProviderOnResponse')]
  public function testOnResponse(int $request_type, Route|string|null $route, bool $expect_no_store): void {
    // Prepare.
    $request = Request::create('/node/1');
    $request->attributes->set(RouteObjectInterface::ROUTE_OBJECT, $route);
    $response = new Response();
    $response->headers->set('Cache-Control', 'public');
    $kill_switch = $this->createMock(KillSwitch::class);
    $kill_switch->expects($expect_no_store ? $this->once() : $this->never())->method('trigger');
    $event = new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, $request_type, $response);

    // Act.
    new PreviewLinkCacheSubscriber($kill_switch)->onResponse($event);

    // Assert.
    $this->assertSame($expect_no_store, $response->headers->hasCacheControlDirective('no-store'));
  }

  /**
   * Data provider for testOnResponse().
   */
  public static function dataProviderOnResponse(): \Iterator {
    $preview_route = new Route('/preview', [], [], ['_preview_link_route' => TRUE]);

    yield 'preview route on a main request' => [HttpKernelInterface::MAIN_REQUEST, $preview_route, TRUE];
    yield 'preview route on a sub-request' => [HttpKernelInterface::SUB_REQUEST, $preview_route, FALSE];
    yield 'route without the preview option' => [HttpKernelInterface::MAIN_REQUEST, new Route('/node'), FALSE];
    yield 'route with a non-true preview option' => [HttpKernelInterface::MAIN_REQUEST, new Route('/node', [], [], ['_preview_link_route' => 'yes']), FALSE];
    yield 'no route object' => [HttpKernelInterface::MAIN_REQUEST, NULL, FALSE];
    yield 'route object that is not a route' => [HttpKernelInterface::MAIN_REQUEST, 'preview', FALSE];
  }

  /**
   * Tests that the subscriber runs after the response is finished.
   */
  public function testGetSubscribedEvents(): void {
    // Act.
    $events = PreviewLinkCacheSubscriber::getSubscribedEvents();

    // Assert.
    $this->assertSame([KernelEvents::RESPONSE => ['onResponse', -10]], $events);
  }

}
